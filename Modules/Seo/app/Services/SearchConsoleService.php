<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Seo\Repositories\Contracts\SearchConsoleRepositoryInterface;
use Modules\Seo\Support\GoogleServiceAccount;
use Modules\Sites\Services\SiteSettingsService;
use RuntimeException;

/**
 * Google Search Console for the current site, read with a service account (Integrations › SEO):
 * clicks per page and day, the queries of each page over 28 days, and the index status of recent
 * articles. The account must be added as a user of the site's property in Search Console.
 */
class SearchConsoleService
{
    public const API = 'https://www.googleapis.com/webmasters/v3';

    public const INSPECT = 'https://searchconsole.googleapis.com/v1/urlInspection/index:inspect';

    /** Days of page data read again on each sync (Google adds data with a delay of 2–3 days). */
    public const PAGE_DAYS = 5;

    /** Articles checked for their index status per sync (Google allows 2,000 a day per property). */
    public const INSPECTIONS_PER_SYNC = 30;

    public function __construct(
        protected SearchConsoleRepositoryInterface $data,
        protected ArticleRepositoryInterface $articles,
        protected SiteSettingsService $settings,
    ) {
    }

    public function hasCredentials(): bool
    {
        return filled(config('seo.search_console.credentials'));
    }

    /**
     * The site's Search Console property: the one set in SEO › Indexing, else the domain
     * property of the site's first domain ("sc-domain:example.com").
     */
    public function property(): ?string
    {
        $set = trim((string) $this->settings->get('indexing.search_console_property', ''));

        if ($set !== '') {
            return $set;
        }

        /** @var Tenant|null $site */
        $site = tenant();
        $domain = $site?->primaryDomain();

        return $domain === null ? null : 'sc-domain:'.preg_replace('/:\d+$/', '', $domain);
    }

    public function isConfigured(): bool
    {
        return $this->hasCredentials() && $this->property() !== null;
    }

    /**
     * Copies the latest data from Search Console.
     *
     * @return array{pages: int, queries: int, inspected: int}
     *
     * @throws RuntimeException when Google refuses (no access to the property, bad key)
     */
    public function sync(): array
    {
        $property = $this->property() ?? throw new RuntimeException('The site has no domain for Search Console.');
        $yesterday = CarbonImmutable::yesterday();

        // The first sync reads 28 days (for the decay report); later ones the last few days again.
        $days = $this->data->lastDate() === null ? 28 : self::PAGE_DAYS;
        $pages = [];
        foreach ($this->query($property, $yesterday->subDays($days - 1), $yesterday, ['date', 'page'], 25000) as $row) {
            $pages[] = ['date' => $row['keys'][0], 'path' => self::path($row['keys'][1])] + self::metrics($row);
        }
        $this->data->savePages(self::merge($pages, ['date', 'path']));

        $queries = [];
        foreach ($this->query($property, $yesterday->subDays(27), $yesterday, ['page', 'query'], 5000) as $row) {
            $queries[] = ['path' => self::path($row['keys'][0]), 'query' => mb_substr((string) $row['keys'][1], 0, 300)] + self::metrics($row);
        }
        $this->data->replaceQueries(self::merge($queries, ['path', 'query']));

        return ['pages' => count($pages), 'queries' => count($queries), 'inspected' => $this->inspectRecent($property)];
    }

    /**
     * Index status of articles published 2–30 days ago that were not checked this week.
     */
    protected function inspectRecent(string $property): int
    {
        /** @var Tenant|null $site */
        $site = tenant();
        $checked = array_flip($this->data->inspectedSince(now()->subDays(7)));
        $count = 0;

        foreach ($this->articles->livePublishedBetween(now()->subDays(30), now()->subDays(2), 200) as $article) {
            $path = $article->url();

            if (isset($checked[$path]) || $site === null) {
                continue;
            }

            $result = $this->post(self::INSPECT, ['inspectionUrl' => $site->url($path), 'siteUrl' => $property])->json('inspectionResult.indexStatusResult', []);

            $this->data->saveInspection(
                $path,
                $article->id,
                (string) ($result['verdict'] ?? 'UNKNOWN'),
                isset($result['coverageState']) ? mb_substr((string) $result['coverageState'], 0, 200) : null,
                isset($result['lastCrawlTime']) ? CarbonImmutable::parse($result['lastCrawlTime']) : null,
            );

            if (++$count >= self::INSPECTIONS_PER_SYNC) {
                break;
            }
        }

        return $count;
    }

    /**
     * The properties the service account can read (for the Integrations test).
     *
     * @return list<string>
     */
    public function properties(): array
    {
        return array_values(array_map(static fn (array $site): string => (string) $site['siteUrl'], (array) $this->get(self::API.'/sites')->json('siteEntry', [])));
    }

    /**
     * @param  list<string>  $dimensions
     * @return list<array{keys: list<string>, clicks: int|float, impressions: int|float, position: float}>
     */
    protected function query(string $property, CarbonImmutable $from, CarbonImmutable $to, array $dimensions, int $limit): array
    {
        return (array) $this->post(self::API.'/sites/'.rawurlencode($property).'/searchAnalytics/query', [
            'startDate' => $from->toDateString(),
            'endDate' => $to->toDateString(),
            'dimensions' => $dimensions,
            'rowLimit' => $limit,
            'dataState' => 'all',
        ])->json('rows', []);
    }

    /** @param  array<string, mixed>  $body */
    protected function post(string $url, array $body): Response
    {
        return $this->check(Http::withToken($this->token())->timeout(60)->post($url, $body));
    }

    protected function get(string $url): Response
    {
        return $this->check(Http::withToken($this->token())->timeout(30)->get($url));
    }

    protected function token(): string
    {
        return GoogleServiceAccount::token((string) config('seo.search_console.credentials'), GoogleServiceAccount::SEARCH_CONSOLE_SCOPE);
    }

    protected function check(Response $response): Response
    {
        if (! $response->successful()) {
            throw new RuntimeException('Search Console answered '.$response->status().': '.($response->json('error.message') ?? 'no details'));
        }

        return $response;
    }

    /** The path of a page URL ("/markets/fed-holds"); the home page is "/". */
    public static function path(string $url): string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);

        return mb_substr(rtrim($path, '/') ?: '/', 0, 500);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array{clicks: int, impressions: int, position: float}
     */
    protected static function metrics(array $row): array
    {
        return ['clicks' => (int) ($row['clicks'] ?? 0), 'impressions' => (int) ($row['impressions'] ?? 0), 'position' => round((float) ($row['position'] ?? 0), 2)];
    }

    /**
     * Rows whose keys became equal (http and https, a trailing slash) are added up.
     *
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $keys
     * @return list<array<string, mixed>>
     */
    protected static function merge(array $rows, array $keys): array
    {
        $merged = [];

        foreach ($rows as $row) {
            $id = implode("\0", array_map(static fn (string $key): string => (string) $row[$key], $keys));

            if (! isset($merged[$id])) {
                $merged[$id] = $row;

                continue;
            }

            $total = $merged[$id]['impressions'] + $row['impressions'];
            $merged[$id]['position'] = $total > 0 ? round(($merged[$id]['position'] * $merged[$id]['impressions'] + $row['position'] * $row['impressions']) / $total, 2) : $row['position'];
            $merged[$id]['clicks'] += $row['clicks'];
            $merged[$id]['impressions'] = $total;
        }

        return array_values($merged);
    }
}
