<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use App\Models\Tenant;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Modules\Articles\Services\PublicContentService;
use RuntimeException;
use Throwable;

/**
 * Core Web Vitals of the selected site (SEO tools › Core Web Vitals), from Google's free APIs with the
 * key entered in Integrations › SEO › PageSpeed & CrUX (config('seo.pagespeed.api_key'), never .env):
 *
 * - Chrome UX Report (CrUX): what real Chrome visitors got over the last 28 days, for the whole site
 *   (origin) and its main pages (home and the most read articles). p75 of LCP, INP and CLS, each
 *   rated good / needs improvement / poor with Google's limits. Pages with too few visits have no data.
 * - PageSpeed Insights v5 (mobile): a lab test of one page on demand, the last ones kept.
 *
 * CrUX knows only public sites: a site without a real domain (*.mediaverse.localhost) gets no data.
 * Answers are kept for 12 hours (CrUX changes once a day).
 */
class WebVitalsService
{
    public const CRUX_API = 'https://chromeuxreport.googleapis.com/v1/records:queryRecord';

    public const PAGESPEED_API = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

    /** CrUX metric => [good up to, poor above] (Google's limits; LCP and INP in ms). */
    public const LIMITS = [
        'largest_contentful_paint' => [2500, 4000],
        'interaction_to_next_paint' => [200, 500],
        'cumulative_layout_shift' => [0.1, 0.25],
    ];

    /** PageSpeed field data names → CrUX names. CLS comes ×100 from PageSpeed. */
    protected const PAGESPEED_FIELD = [
        'LARGEST_CONTENTFUL_PAINT_MS' => 'largest_contentful_paint',
        'INTERACTION_TO_NEXT_PAINT' => 'interaction_to_next_paint',
        'CUMULATIVE_LAYOUT_SHIFT_SCORE' => 'cumulative_layout_shift',
    ];

    /** Domains CrUX can never know (local and reserved names). */
    protected const LOCAL_SUFFIXES = ['localhost', '.localhost', '.test', '.local', '.invalid', '.example', '.internal'];

    protected const REPORT_KEY = 'web_vitals.report';

    protected const TESTS_KEY = 'web_vitals.tests';

    protected const REPORT_TTL = 43200;

    protected const KEEP_TESTS = 10;

    protected const TOP_PAGES = 5;

    public function __construct(protected PublicContentService $content)
    {
    }

    public function hasKey(): bool
    {
        return filled(config('seo.pagespeed.api_key'));
    }

    /** "https://example.com" for a site with a public domain, null for a local one or none. */
    public function origin(): ?string
    {
        /** @var Tenant|null $site */
        $site = tenant();
        $domain = strtolower((string) preg_replace('/:\d+$/', '', (string) $site?->primaryDomain()));

        if ($domain === '' || filter_var($domain, FILTER_VALIDATE_IP) !== false) {
            return null;
        }

        foreach (self::LOCAL_SUFFIXES as $suffix) {
            if ($domain === ltrim($suffix, '.') || str_ends_with($domain, $suffix)) {
                return null;
            }
        }

        return 'https://'.$domain;
    }

    /**
     * Everything the page shows. $fresh asks Google again instead of using the 12-hour copy.
     *
     * @return array{has_key: bool, origin: ?string, site: ?array, pages: list<array{url: string, label: string, metrics: ?array}>, period: ?string, checked_at: ?Carbon, error: ?string, tests: list<array>}
     */
    public function report(bool $fresh = false): array
    {
        $report = ['has_key' => $this->hasKey(), 'origin' => $this->origin(), 'site' => null, 'pages' => [], 'period' => null, 'checked_at' => null, 'error' => null, 'tests' => $this->tests()];

        if (! $report['has_key'] || $report['origin'] === null) {
            return $report;
        }

        if ($fresh) {
            Cache::forget(self::REPORT_KEY);
        }

        try {
            $field = Cache::remember(self::REPORT_KEY, self::REPORT_TTL, fn (): array => $this->fieldData((string) $report['origin']));
        } catch (Throwable $e) {
            return [...$report, 'error' => $e->getMessage()];
        }

        return [...$report, 'site' => $field['site'], 'pages' => $field['pages'], 'period' => $field['period'], 'checked_at' => Carbon::parse($field['checked_at'])];
    }

    /**
     * The pages a test can be run on: the home page and the most read articles.
     *
     * @return array<string, string> url => label
     */
    public function pages(): array
    {
        $origin = $this->origin();

        if ($origin === null) {
            return [];
        }

        $pages = [$origin.'/' => __('seo.web_vitals.home')];

        foreach ($this->content->mostRead(self::TOP_PAGES) as $article) {
            $pages[$origin.$article->url()] = (string) $article->title;
        }

        return $pages;
    }

    /**
     * Runs PageSpeed Insights (mobile) on one page of the site and keeps the result.
     *
     * @return array{url: string, score: ?int, lab: array<string, ?float>, field: ?array, at: string}
     *
     * @throws RuntimeException when there is no key, the URL is not on the site, or Google answers with an error
     */
    public function test(string $url): array
    {
        $origin = $this->origin();

        if (! $this->hasKey() || $origin === null) {
            throw new RuntimeException(__('seo.web_vitals.not_ready'));
        }

        if ($url === '' || str_starts_with($url, '/')) {
            $url = $origin.'/'.ltrim($url, '/');
        }

        if (! str_starts_with($url, $origin.'/') && $url !== $origin) {
            throw new RuntimeException(__('seo.web_vitals.not_this_site', ['origin' => $origin]));
        }

        $response = Http::timeout(120)->get(self::PAGESPEED_API, [
            'url' => $url,
            'strategy' => 'mobile',
            'category' => 'performance',
            'key' => (string) config('seo.pagespeed.api_key'),
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('PageSpeed Insights: '.mb_substr((string) ($response->json('error.message') ?? $response->body()), 0, 300));
        }

        $audit = fn (string $name): ?float => is_numeric($value = $response->json("lighthouseResult.audits.{$name}.numericValue")) ? (float) $value : null;
        $score = $response->json('lighthouseResult.categories.performance.score');

        $result = [
            'url' => $url,
            'score' => is_numeric($score) ? (int) round((float) $score * 100) : null,
            'lab' => [
                'largest_contentful_paint' => $audit('largest-contentful-paint'),
                'cumulative_layout_shift' => $audit('cumulative-layout-shift'),
                'total_blocking_time' => $audit('total-blocking-time'),
                'first_contentful_paint' => $audit('first-contentful-paint'),
                'speed_index' => $audit('speed-index'),
            ],
            'field' => $this->pageSpeedField((array) $response->json('loadingExperience.metrics', [])),
            'at' => now()->toIso8601String(),
        ];

        Cache::forever(self::TESTS_KEY, array_slice([$result, ...$this->tests()], 0, self::KEEP_TESTS));

        return $result;
    }

    /** The last PageSpeed tests, newest first. @return list<array> */
    public function tests(): array
    {
        return array_values((array) Cache::get(self::TESTS_KEY, []));
    }

    /** "good", "needs_improvement" or "poor" for a CrUX metric's p75. */
    public static function rating(string $metric, ?float $value): ?string
    {
        if ($value === null || ! isset(self::LIMITS[$metric])) {
            return null;
        }

        [$good, $poor] = self::LIMITS[$metric];

        return match (true) {
            $value <= $good => 'good',
            $value <= $poor => 'needs_improvement',
            default => 'poor',
        };
    }

    /**
     * CrUX for the origin and the main pages.
     *
     * @return array{site: ?array, pages: list<array>, period: ?string, checked_at: string}
     */
    protected function fieldData(string $origin): array
    {
        $site = $this->crux(['origin' => $origin]);
        $pages = [];

        foreach ($this->pages() as $url => $label) {
            $pages[] = ['url' => $url, 'label' => $label, 'metrics' => $this->crux(['url' => $url])['metrics'] ?? null];
        }

        return ['site' => $site['metrics'] ?? null, 'pages' => $pages, 'period' => $site['period'] ?? null, 'checked_at' => now()->toIso8601String()];
    }

    /**
     * One CrUX record (all devices), or null when CrUX has no data for it (404).
     *
     * @param  array<string, string>  $target  ['origin' => ...] or ['url' => ...]
     * @return array{metrics: array<string, array{p75: float, good: ?float, rating: ?string}>, period: ?string}|null
     */
    protected function crux(array $target): ?array
    {
        $response = Http::timeout(20)->post(self::CRUX_API.'?key='.urlencode((string) config('seo.pagespeed.api_key')), $target);

        if ($response->status() === 404) {
            return null;
        }

        if (! $response->successful()) {
            throw new RuntimeException('Chrome UX Report: '.mb_substr((string) ($response->json('error.message') ?? $response->body()), 0, 300));
        }

        $metrics = [];

        foreach (array_keys(self::LIMITS) as $name) {
            $p75 = $response->json("record.metrics.{$name}.percentiles.p75");

            if (! is_numeric($p75)) {
                continue;
            }

            $good = $response->json("record.metrics.{$name}.histogram.0.density");
            $metrics[$name] = ['p75' => (float) $p75, 'good' => is_numeric($good) ? (float) $good : null, 'rating' => self::rating($name, (float) $p75)];
        }

        $first = $response->json('record.collectionPeriod.firstDate');
        $last = $response->json('record.collectionPeriod.lastDate');
        $period = is_array($first) && is_array($last)
            ? sprintf('%04d-%02d-%02d – %04d-%02d-%02d', $first['year'] ?? 0, $first['month'] ?? 0, $first['day'] ?? 0, $last['year'] ?? 0, $last['month'] ?? 0, $last['day'] ?? 0)
            : null;

        return $metrics === [] ? null : ['metrics' => $metrics, 'period' => $period];
    }

    /**
     * Field data PageSpeed sends with a test (CrUX of the page, or of the site when the page has too few visits).
     *
     * @param  array<string, mixed>  $metrics
     * @return array<string, array{p75: float, good: ?float, rating: ?string}>|null
     */
    protected function pageSpeedField(array $metrics): ?array
    {
        $field = [];

        foreach (self::PAGESPEED_FIELD as $from => $name) {
            $p75 = Arr::get($metrics, "{$from}.percentile");

            if (is_numeric($p75)) {
                $value = $name === 'cumulative_layout_shift' ? (float) $p75 / 100 : (float) $p75;
                $field[$name] = ['p75' => $value, 'good' => null, 'rating' => self::rating($name, $value)];
            }
        }

        return $field === [] ? null : $field;
    }
}
