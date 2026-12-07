<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Analytics\Repositories\Contracts\SiteStatsRepositoryInterface;
use Modules\Analytics\Repositories\Contracts\TrackingRepositoryInterface;
use Modules\Analytics\Support\ReportCache;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;

/**
 * Turns raw visits into daily stats (site database) and copies each site's
 * daily totals to the central database for the "All sites" dashboard.
 */
class RollupService
{
    public function __construct(
        protected ReportRepositoryInterface $reports,
        protected SiteStatsRepositoryInterface $siteStats,
        protected TrackingRepositoryInterface $tracking,
        protected ArticleRepositoryInterface $articles,
    ) {
    }

    /**
     * Roll up one day for the current site (tenancy must be initialized).
     */
    public function rollupDay(CarbonInterface $date): void
    {
        $rows = $this->reports->computeDay($date);
        $rows = [...$rows, ...$this->articleGroupRows($rows)];
        $this->reports->replaceDay($date, $rows);
        $this->reports->replaceGoalsDay($date, $this->reports->computeGoalsDay($date, (new Article)->getMorphClass()));
        $this->reports->replaceSearchesDay($date, $this->reports->computeSearchesDay($date));
        ReportCache::flush();

        $total = collect($rows)->firstWhere('dimension', 'total') ?? [];

        $this->siteStats->upsertDay((string) tenant()->getTenantKey(), $date, [
            'page_views' => $total['page_views'] ?? 0,
            'visits' => $total['visits'] ?? 0,
            'visitors' => $total['visitors'] ?? 0,
            'new_visitors' => $total['new_visitors'] ?? 0,
            'bounces' => $total['bounces'] ?? 0,
            'engaged_seconds' => $total['engaged_seconds'] ?? 0,
            'articles_published' => $this->articles->countPublishedBetween($date->copy()->startOfDay(), $date->copy()->endOfDay()),
        ]);
    }

    /**
     * Keeps today's numbers fresh for the reports: rolls up today when a report shows it
     * and the last refresh is older than "today_refresh_seconds" (once per site, not per widget).
     */
    public function refreshToday(): void
    {
        $seconds = (int) config('analytics.today_refresh_seconds', 300);

        if ($seconds > 0 && Cache::add('analytics_today_refreshed', true, $seconds)) {
            $this->rollupDay(CarbonImmutable::today());
        }
    }

    /**
     * Articles grouped by their category and by their author ("article_category", "article_author"),
     * summed from the day's article rows. Visitors are summed per article, so a reader of two
     * articles of one category counts twice there.
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    protected function articleGroupRows(array $rows): array
    {
        $articles = array_values(array_filter($rows, fn (array $row) => $row['dimension'] === 'article'));
        $info = $this->articles->categoryAndAuthorOf(array_map(fn (array $row) => (int) $row['value'], $articles));
        $groups = [];

        foreach ($articles as $row) {
            $article = $info[(int) $row['value']] ?? null;

            foreach (['article_category' => 'category', 'article_author' => 'author'] as $dimension => $field) {
                if ($article === null || $article[$field.'_id'] === null) {
                    continue;
                }

                $key = $dimension.'|'.$article[$field.'_id'];
                $group = $groups[$key] ?? array_merge($row, ['dimension' => $dimension, 'value' => (string) $article[$field.'_id'], 'label' => $article[$field]]);

                if (isset($groups[$key])) {
                    foreach (ReportRepositoryInterface::METRICS as $metric) {
                        $group[$metric] += $row[$metric];
                    }
                }

                $groups[$key] = $group;
            }
        }

        return array_values($groups);
    }

    /**
     * Roll up the given days on every site (or one site).
     *
     * @param  list<CarbonInterface>  $dates
     */
    public function rollupSites(array $dates, ?string $siteId = null): int
    {
        $sites = $siteId ? [$siteId] : null;
        $count = 0;

        tenancy()->runForMultiple($sites, function (Tenant $site) use ($dates, &$count): void {
            foreach ($dates as $date) {
                $this->rollupDay($date);
            }
            $count++;
        });

        return $count;
    }

    /**
     * Delete raw data older than the retention period on every site.
     */
    public function pruneSites(int $retentionDays): int
    {
        $deleted = 0;

        tenancy()->runForMultiple(null, function () use ($retentionDays, &$deleted): void {
            $deleted += $this->tracking->pruneBefore(now()->subDays($retentionDays)->startOfDay());
        });

        return $deleted;
    }
}
