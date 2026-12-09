<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Modules\Analytics\Filament\Widgets\Concerns\BuildsStats;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;
use Modules\Analytics\Support\Format;

/** Time on site: average and median engaged time per visit and per page, and how far pages are read. */
class TimeStatsWidget extends StatsOverviewWidget
{
    use BuildsStats;
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 3;
    }

    protected function getStats(): array
    {
        $report = app(SiteReportService::class)->timeOnSite($this->range());
        $now = $report['current'];
        $before = $report['previous'];

        return [
            $this->stat(__('analytics.time_stats_widget.avg_engaged_time_per_visit'), Format::duration($now['avg_visit']), $now['avg_visit'], $before['avg_visit'] ?? null),
            $this->stat(__('analytics.time_stats_widget.median_per_visit'), Format::duration($now['median_visit']), $now['median_visit'], $before['median_visit'] ?? null, help: __('analytics.time_stats_widget.estimated_time_buckets')),
            $this->stat(__('analytics.time_stats_widget.pages_read_50'), $now['scroll'][50].'%', $now['scroll'][50], $before['scroll'][50] ?? null),
            $this->stat(__('analytics.time_stats_widget.avg_engaged_time_per_page'), Format::duration($now['avg_page']), $now['avg_page'], $before['avg_page'] ?? null),
            $this->stat(__('analytics.time_stats_widget.median_per_page'), Format::duration($now['median_page']), $now['median_page'], $before['median_page'] ?? null, help: __('analytics.time_stats_widget.estimated_time_buckets')),
            $this->stat(__('analytics.time_stats_widget.pages_read_end'), $now['scroll'][100].'%', $now['scroll'][100], $before['scroll'][100] ?? null),
        ];
    }
}
