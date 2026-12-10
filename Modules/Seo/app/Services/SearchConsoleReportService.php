<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Carbon\CarbonImmutable;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Seo\Repositories\Contracts\SearchConsoleRepositoryInterface;

/**
 * What the site's Search Console data says to do:
 * - striking distance: queries where an article ranks 8–20 with real impressions (a better title
 *   or more depth can bring it to page one);
 * - decay: articles whose clicks of the last 14 days fell 40%+ against the 14 days before (refresh);
 * - not indexed: recent articles Google has not indexed, with its reason.
 */
class SearchConsoleReportService
{
    public const STRIKING_FROM = 8.0;

    public const STRIKING_TO = 20.0;

    public const STRIKING_MIN_IMPRESSIONS = 30;

    /** Searches where the best page ranks below this get a new article (phase 19 step 2). */
    public const WEAK_FROM = 20.0;

    public const WEAK_MIN_IMPRESSIONS = 50;

    public const DECAY_DROP = 0.4;

    public const DECAY_MIN_CLICKS = 10;

    /** @var array<string, Article|null> */
    protected array $articleCache = [];

    public function __construct(
        protected SearchConsoleRepositoryInterface $data,
        protected ArticleRepositoryInterface $articles,
        protected SearchConsoleService $console,
    ) {
    }

    /** @return array<string, mixed> */
    public function report(): array
    {
        $last = $this->data->lastDate();
        $report = [
            'has_credentials' => $this->console->hasCredentials(),
            'property' => $this->console->property(),
            'last_date' => $last,
            'totals' => null,
            'top' => [],
            'striking' => [],
            'weak' => [],
            'decaying' => [],
            'not_indexed' => [],
        ];

        if ($last === null) {
            return $report;
        }

        $last = CarbonImmutable::instance($last);
        $from = $last->subDays(27);

        $report['totals'] = [
            'current' => $this->data->totals($from, $last),
            'previous' => $this->data->totals($from->subDays(28), $from->subDay()),
        ];
        $report['top'] = $this->data->pages($from, $last, 15)->map(fn (object $row): array => $this->row($row->path) + [
            'clicks' => (int) $row->clicks, 'impressions' => (int) $row->impressions, 'position' => round((float) $row->position, 1),
        ])->all();
        $report['striking'] = $this->striking();
        $report['weak'] = $this->weak();
        $report['decaying'] = $this->decaying($last);
        $report['not_indexed'] = $this->data->notIndexed(20)->map(fn ($row): array => $this->row($row->path) + [
            'verdict' => $row->verdict, 'coverage' => $row->coverage, 'checked_at' => $row->checked_at,
        ])->all();

        return $report;
    }

    /** @return list<array<string, mixed>> */
    public function striking(int $limit = 20): array
    {
        return $this->data->queriesRanking(self::STRIKING_FROM, self::STRIKING_TO, self::STRIKING_MIN_IMPRESSIONS, $limit)
            ->map(fn ($row): array => $this->row($row->path) + [
                'query' => $row->query, 'clicks' => $row->clicks, 'impressions' => $row->impressions, 'position' => round($row->position, 1),
            ])
            ->values()->all();
    }

    /**
     * Searches people make where the site has no good page (the best one ranks below 20): ideas
     * for new articles.
     *
     * @return list<array{query: string, impressions: int, position: float, path: string|null, article: Article|null}>
     */
    public function weak(int $limit = 20): array
    {
        return $this->data->weakQueries(self::WEAK_FROM, self::WEAK_MIN_IMPRESSIONS, $limit)
            ->map(fn ($row): array => [
                'query' => (string) $row->query,
                'impressions' => (int) $row->impressions,
                'position' => round((float) $row->position, 1),
                'path' => $row->path,
                'article' => $row->path !== null ? $this->articleAt((string) $row->path) : null,
            ])
            ->values()->all();
    }

    /** @return list<array<string, mixed>> */
    public function decaying(CarbonImmutable $last, int $limit = 20): array
    {
        $recent = $this->data->clicksByPath($last->subDays(13), $last);
        $before = $this->data->clicksByPath($last->subDays(27), $last->subDays(14));
        $rows = [];

        foreach ($before as $path => $clicks) {
            $now = $recent[$path] ?? 0;

            if ($clicks >= self::DECAY_MIN_CLICKS && $now <= $clicks * (1 - self::DECAY_DROP)) {
                $rows[] = $this->row((string) $path) + ['before' => $clicks, 'now' => $now, 'change' => (int) round(($now - $clicks) / $clicks * 100)];
            }
        }

        usort($rows, static fn (array $a, array $b): int => ($b['before'] - $b['now']) <=> ($a['before'] - $a['now']));

        return array_slice($rows, 0, $limit);
    }

    /**
     * The page's queries, for a title suggestion.
     *
     * @return list<array{query: string, clicks: int, impressions: int, position: float}>
     */
    public function queriesFor(string $path, int $limit = 15): array
    {
        return $this->data->queriesFor($path, $limit)
            ->map(static fn ($row): array => ['query' => $row->query, 'clicks' => $row->clicks, 'impressions' => $row->impressions, 'position' => round($row->position, 1)])
            ->all();
    }

    public function articleAt(string $path): ?Article
    {
        if (! array_key_exists($path, $this->articleCache)) {
            $slug = basename($path);
            $article = $path !== '/' && $slug !== '' ? $this->articles->findLiveBySlug($slug) : null;
            $this->articleCache[$path] = $article !== null && $article->url() === $path ? $article : null;
        }

        return $this->articleCache[$path];
    }

    /** @return array{path: string, article: Article|null} */
    protected function row(string $path): array
    {
        return ['path' => $path, 'article' => $this->articleAt($path)];
    }
}
