<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use App\Models\Tenant;
use Carbon\CarbonInterface;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Analytics\Repositories\Contracts\SiteStatsRepositoryInterface;
use Modules\Analytics\Repositories\Contracts\TrackingRepositoryInterface;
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
        $this->reports->replaceDay($date, $rows);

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
