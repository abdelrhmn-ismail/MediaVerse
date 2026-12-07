<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Analytics\Data\DateRange;
use Modules\Analytics\Repositories\Contracts\ReportRepositoryInterface;
use Modules\Analytics\Repositories\Contracts\SiteStatsRepositoryInterface;
use Modules\Analytics\Support\Format;
use Modules\Core\Support\CsvExport;
use Modules\Sites\Services\SiteContext;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Numbers for the home dashboards. A site's home reads the site's daily stats (the full
 * reports are in SiteReportService); the "All sites" report reads the central site_daily_stats.
 */
class AnalyticsReportService
{
    public function __construct(
        protected ReportRepositoryInterface $reports,
        protected SiteStatsRepositoryInterface $siteStats,
        protected SiteContext $sites,
    ) {
    }

    /**
     * Totals of the current site for a period, with the previous period for trends.
     *
     * @return array{current: array<string, float|int>, previous: array<string, float|int>, series: Collection}
     */
    public function siteOverview(DateRange $range): array
    {
        $previous = $range->previous();
        $series = $this->reports->totalsSeries($range->from, $range->to);

        return [
            'current' => $this->summarize($series),
            'previous' => $this->summarize($this->reports->totalsSeries($previous->from, $previous->to)),
            'series' => $this->fillDays($series, $range->from, $range->to),
        ];
    }

    /** @return Collection<int, object> */
    public function siteTop(string $dimension, DateRange $range, int $limit = 10, string $orderBy = 'page_views'): Collection
    {
        return $this->reports->top($dimension, $range->from, $range->to, $limit, $orderBy);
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
    public function allSitesOverview(DateRange $range): array
    {
        $previous = $range->previous();
        $rows = $this->siteStats->between($range->from, $range->to);

        return [
            'current' => $this->summarize($rows),
            'previous' => $this->summarize($this->siteStats->between($previous->from, $previous->to)),
            'perSite' => $this->siteStats->totalsPerSite($range->from, $range->to),
            'series' => $rows->groupBy('tenant_id')->map(fn (Collection $siteRows) => $this->fillDays($siteRows, $range->from, $range->to)),
        ];
    }

    /**
     * All sites: one summary per site for the period and the previous one, keyed by site id.
     *
     * @return array<string, array{current: array<string, float|int>, previous: array<string, float|int>}>
     */
    public function sitesComparison(DateRange|string $range): array
    {
        $range = $range instanceof DateRange ? $range : DateRange::preset($range);
        $previousRange = $range->previous();

        $current = $this->siteStats->between($range->from, $range->to)->groupBy('tenant_id');
        $previous = $this->siteStats->between($previousRange->from, $previousRange->to)->groupBy('tenant_id');

        return $current->keys()->merge($previous->keys())->unique()
            ->mapWithKeys(fn (string $siteId) => [$siteId => [
                'current' => $this->summarize($current->get($siteId, collect())),
                'previous' => $this->summarize($previous->get($siteId, collect())),
            ]])
            ->all();
    }

    /**
     * All sites side by side: the main numbers of each site with the change against the
     * previous period, biggest site first.
     *
     * @return list<array<string, mixed>>
     */
    public function sitesTable(DateRange $range): array
    {
        $comparison = $this->sitesComparison($range);
        $empty = $this->summarize(collect());

        return $this->sites->switchableSites()->map(function ($site) use ($comparison, $empty, $range): array {
            $now = $comparison[$site->id]['current'] ?? $empty;
            $before = $comparison[$site->id]['previous'] ?? $empty;
            $change = fn (string $metric) => $range->compare ? Format::change($now[$metric], $before[$metric]) : null;

            return [
                'id' => $site->id,
                'name' => $site->name,
                'status' => $site->status->getLabel(),
                'statusColor' => $site->status->getColor(),
                'url' => $site->url(),
                'visitors' => $now['visitors'],
                'visitors_change' => $change('visitors'),
                'visits' => $now['visits'],
                'visits_change' => $change('visits'),
                'page_views' => $now['page_views'],
                'page_views_change' => $change('page_views'),
                'new_visitors_share' => $now['visits'] > 0 ? round($now['new_visitors'] / $now['visits'] * 100, 1) : 0.0,
                'pages_per_visit' => $now['pages_per_visit'],
                'avg_engaged_seconds' => $now['avg_engaged_seconds'],
                'engaged_change' => $change('avg_engaged_seconds'),
                'bounce_rate' => $now['bounce_rate'],
                'bounce_change' => $change('bounce_rate'),
                'articles_published' => $now['articles_published'],
            ];
        })->sortByDesc('page_views')->values()->all();
    }

    /** All sites side by side as a CSV download. */
    public function sitesCsv(DateRange $range): StreamedResponse
    {
        $rows = array_map(fn (array $site) => [
            $site['id'], $site['name'], $site['status'], $site['visitors'], $site['visitors_change'], $site['visits'],
            $site['page_views'], $site['page_views_change'], $site['new_visitors_share'], $site['pages_per_visit'],
            $site['avg_engaged_seconds'], $site['bounce_rate'], $site['articles_published'],
        ], $this->sitesTable($range));

        return CsvExport::stream(
            "analytics-all-sites-{$range->from->toDateString()}-{$range->to->toDateString()}.csv",
            $rows,
            ['Site', 'Name', 'Status', 'Visitors', 'Visitors change (%)', 'Visits', 'Page views', 'Page views change (%)', 'New visits (%)', 'Pages / visit', 'Avg. engaged (seconds)', 'Bounce rate (%)', 'Articles published'],
        );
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
