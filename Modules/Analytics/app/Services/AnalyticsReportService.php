<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Analytics\Repositories\Contracts\SiteStatsRepositoryInterface;

/**
 * Numbers for the dashboards. Site reports read the selected site's daily stats;
 * the "All sites" report reads the central site_daily_stats.
 */
class AnalyticsReportService
{
    public const PERIODS = ['today' => 'Today', '7d' => 'Last 7 days', '30d' => 'Last 30 days', '90d' => 'Last 90 days', '365d' => 'Last 12 months'];

    public function __construct(
        protected ReportRepositoryInterface $reports,
        protected SiteStatsRepositoryInterface $siteStats,
    ) {
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: CarbonImmutable, 3: CarbonImmutable} from, to, previous from, previous to
     */
    public function range(?string $period): array
    {
        $to = CarbonImmutable::today();
        $days = match ($period) {
            'today' => 1,
            '7d' => 7,
            '90d' => 90,
            '365d' => 365,
            default => 30,
        };
        $from = $to->subDays($days - 1);

        return [$from, $to, $from->subDays($days), $from->subDay()];
    }

    /**
     * Totals of the current site for a period, with the previous period for trends.
     *
     * @return array{current: array<string, float|int>, previous: array<string, float|int>, series: Collection}
     */
    public function siteOverview(?string $period): array
    {
        [$from, $to, $prevFrom, $prevTo] = $this->range($period);

        $series = $this->reports->totalsSeries($from, $to);

        return [
            'current' => $this->summarize($series),
            'previous' => $this->summarize($this->reports->totalsSeries($prevFrom, $prevTo)),
            'series' => $this->fillDays($series, $from, $to),
        ];
    }

    /** @return Collection<int, object> */
    public function siteTop(string $dimension, ?string $period, int $limit = 10, string $orderBy = 'page_views'): Collection
    {
        [$from, $to] = $this->range($period);

        return $this->reports->top($dimension, $from, $to, $limit, $orderBy);
    }

    public function realtimeVisitors(int $minutes = 5): int
    {
        return $this->reports->activeVisitors(now()->subMinutes($minutes));
    }

    /** @return Collection<int, object> */
    public function realtimePages(int $minutes = 30): Collection
    {
        return $this->reports->activePages(now()->subMinutes($minutes));
    }

    /**
     * One item (an article, a category, ...) over the last $days days: totals and a day-by-day series.
     *
     * @return array{page_views: int, visitors: int, avg_engaged_seconds: int, series: Collection}
     */
    public function itemOverview(string $dimension, string $value, int $days = 30): array
    {
        $to = CarbonImmutable::today();
        $from = $to->subDays($days - 1);
        $rows = $this->reports->itemSeries($dimension, $value, $from, $to);
        $views = (int) $rows->sum('page_views');

        return [
            'page_views' => $views,
            'visitors' => (int) $rows->sum('visitors'),
            'avg_engaged_seconds' => $views > 0 ? (int) round($rows->sum('engaged_seconds') / $views) : 0,
            'series' => $this->fillDays($rows, $from, $to),
        ];
    }

    /** @return Collection<int, \Modules\Analytics\Models\Visit> */
    public function latestVisits(int $limit = 15): Collection
    {
        return $this->reports->latestVisits($limit);
    }

    /**
     * All sites: totals, per-site totals and daily series per site.
     *
     * @return array{current: array<string, float|int>, previous: array<string, float|int>, perSite: Collection, series: Collection}
     */
    public function allSitesOverview(?string $period): array
    {
        [$from, $to, $prevFrom, $prevTo] = $this->range($period);

        $rows = $this->siteStats->between($from, $to);

        return [
            'current' => $this->summarize($rows),
            'previous' => $this->summarize($this->siteStats->between($prevFrom, $prevTo)),
            'perSite' => $this->siteStats->totalsPerSite($from, $to),
            'series' => $rows->groupBy('tenant_id')->map(fn (Collection $siteRows) => $this->fillDays($siteRows, $from, $to)),
        ];
    }

    /**
     * All sites: one summary per site for the period and the previous one, keyed by site id.
     *
     * @return array<string, array{current: array<string, float|int>, previous: array<string, float|int>}>
     */
    public function sitesComparison(?string $period): array
    {
        [$from, $to, $prevFrom, $prevTo] = $this->range($period);

        $current = $this->siteStats->between($from, $to)->groupBy('tenant_id');
        $previous = $this->siteStats->between($prevFrom, $prevTo)->groupBy('tenant_id');

        return $current->keys()->merge($previous->keys())->unique()
            ->mapWithKeys(fn (string $siteId) => [$siteId => [
                'current' => $this->summarize($current->get($siteId, collect())),
                'previous' => $this->summarize($previous->get($siteId, collect())),
            ]])
            ->all();
    }

    /**
     * @return array<string, float|int>
     */
    protected function summarize(Collection $rows): array
    {
        $visits = (int) $rows->sum('visits');

        return [
            'page_views' => (int) $rows->sum('page_views'),
            'visits' => $visits,
            'visitors' => (int) $rows->sum('visitors'),
            'new_visitors' => (int) $rows->sum('new_visitors'),
            'bounce_rate' => $visits > 0 ? round($rows->sum('bounces') / $visits * 100, 1) : 0.0,
            'avg_engaged_seconds' => $visits > 0 ? (int) round($rows->sum('engaged_seconds') / $visits) : 0,
            'pages_per_visit' => $visits > 0 ? round($rows->sum('page_views') / $visits, 2) : 0.0,
            'articles_published' => (int) $rows->sum('articles_published'),
        ];
    }

    /**
     * One entry per day (missing days = zeros), keyed by Y-m-d.
     */
    protected function fillDays(Collection $rows, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $byDate = $rows->keyBy(fn ($row) => CarbonImmutable::parse($row->date)->toDateString());
        $days = collect();

        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $row = $byDate->get($day->toDateString());
            $days->put($day->toDateString(), [
                'page_views' => (int) ($row->page_views ?? 0),
                'visits' => (int) ($row->visits ?? 0),
                'visitors' => (int) ($row->visitors ?? 0),
            ]);
        }

        return $days;
    }
}
