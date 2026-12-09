<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Modules\Analytics\Filament\Widgets\Concerns\BuildsStats;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;
use Modules\Analytics\Support\Format;

/** Analytics → Overview: every headline number of the range, with the change against the previous period. */
class OverviewStatsWidget extends StatsOverviewWidget
{
    use BuildsStats;
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $report = app(SiteReportService::class)->overview($this->range());
        $now = $report['current'];
        $before = $report['previous'];
        $previous = fn (string $metric): int|float|null => $before[$metric] ?? null;

        return [
            $this->stat(__('analytics.overview_stats_widget.visitors'), Format::count($now['visitors']), $now['visitors'], $previous('visitors'), chart: $report['series']['visitors'], help: __('analytics.overview_stats_widget.unique_visitors_per_day_added_up')),
            $this->stat(__('analytics.overview_stats_widget.new_visitors'), Format::count($now['new_visitors']), $now['new_visitors'], $previous('new_visitors')),
            $this->stat(__('analytics.overview_stats_widget.returning_visitors'), Format::count($now['returning_visitors']), $now['returning_visitors'], $previous('returning_visitors')),
            $this->stat(__('analytics.overview_stats_widget.sessions'), Format::count($now['visits']), $now['visits'], $previous('visits'), chart: $report['series']['visits']),
            $this->stat(__('analytics.overview_stats_widget.page_views'), Format::count($now['page_views']), $now['page_views'], $previous('page_views'), chart: $report['series']['page_views']),
            $this->stat(__('analytics.overview_stats_widget.pages_per_session'), Format::number((float) $now['pages_per_visit'], 2), $now['pages_per_visit'], $previous('pages_per_visit')),
            $this->stat(__('analytics.overview_stats_widget.avg_engaged_time'), Format::duration((int) $now['avg_engaged_seconds']), $now['avg_engaged_seconds'], $previous('avg_engaged_seconds'), help: __('analytics.overview_stats_widget.time_visitor_actually_read_tab_visible')),
            $this->stat(__('analytics.overview_stats_widget.median_engaged_time'), Format::duration((int) $now['median_engaged_seconds']), $now['median_engaged_seconds'], $previous('median_engaged_seconds'), help: __('analytics.overview_stats_widget.half_sessions_were_shorter_than_estimated')),
            $this->stat(__('analytics.overview_stats_widget.engagement_rate'), $now['engagement_rate'].'%', $now['engagement_rate'], $previous('engagement_rate'), help: __('analytics.overview_stats_widget.sessions_2_pages_10_seconds_reading')),
            $this->stat(__('analytics.overview_stats_widget.bounce_rate'), $now['bounce_rate'].'%', $now['bounce_rate'], $previous('bounce_rate'), lowerIsBetter: true),
        ];
    }
}
