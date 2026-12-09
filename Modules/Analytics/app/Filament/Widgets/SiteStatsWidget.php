<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Modules\Analytics\Filament\Widgets\Concerns\BuildsStats;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Analytics\Support\Format;

/** Selected site: headline numbers for the period. */
class SiteStatsWidget extends StatsOverviewWidget
{
    use BuildsStats;
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $range = $this->range();
        $report = app(AnalyticsReportService::class)->siteOverview($range);
        [$now, $before] = [$report['current'], $range->compare ? $report['previous'] : []];
        $series = $report['series'];

        return [
            $this->stat(__('analytics.site_stats_widget.page_views'), Format::count($now['page_views']), $now['page_views'], $before['page_views'] ?? null, chart: $series->pluck('page_views')->values()->all()),
            $this->stat(__('analytics.site_stats_widget.unique_visitors'), Format::count($now['visitors']), $now['visitors'], $before['visitors'] ?? null, chart: $series->pluck('visitors')->values()->all()),
            $this->stat(__('analytics.site_stats_widget.visits'), Format::count($now['visits']), $now['visits'], $before['visits'] ?? null, chart: $series->pluck('visits')->values()->all()),
            $this->stat(__('analytics.site_stats_widget.bounce_rate'), $now['bounce_rate'].'%', $now['bounce_rate'], $before['bounce_rate'] ?? null, lowerIsBetter: true),
            $this->stat(__('analytics.site_stats_widget.avg_engaged_time'), Format::duration($now['avg_engaged_seconds']), $now['avg_engaged_seconds'], $before['avg_engaged_seconds'] ?? null),
            $this->stat(__('analytics.site_stats_widget.pages_per_visit'), (string) $now['pages_per_visit'], $now['pages_per_visit'], $before['pages_per_visit'] ?? null),
        ];
    }
}
