<?php

declare(strict_types=1);

namespace Modules\Analytics\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\Analytics\Models\SiteDailyStat;
use Modules\Analytics\Repositories\Contracts\SiteStatsRepositoryInterface;

class SiteStatsRepository implements SiteStatsRepositoryInterface
{
    public function upsertDay(string $siteId, CarbonInterface $date, array $metrics): void
    {
        SiteDailyStat::query()->updateOrCreate(
            ['tenant_id' => $siteId, 'date' => $date->toDateString()],
            $metrics,
        );
    }

    public function between(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return SiteDailyStat::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')
            ->get();
    }

    public function totalsPerSite(CarbonInterface $from, CarbonInterface $to): Collection
    {
        return SiteDailyStat::query()
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('tenant_id, SUM(page_views) page_views, SUM(visits) visits, SUM(visitors) visitors, SUM(new_visitors) new_visitors, SUM(bounces) bounces, SUM(engaged_seconds) engaged_seconds, SUM(articles_published) articles_published')
            ->groupBy('tenant_id')
            ->get()
            ->keyBy('tenant_id');
    }
}
