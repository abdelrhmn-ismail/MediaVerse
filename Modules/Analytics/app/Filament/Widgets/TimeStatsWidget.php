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
            $this->stat('Avg. engaged time per visit', Format::duration($now['avg_visit']), $now['avg_visit'], $before['avg_visit'] ?? null),
            $this->stat('Median per visit', Format::duration($now['median_visit']), $now['median_visit'], $before['median_visit'] ?? null, help: 'Estimated from the time buckets.'),
            $this->stat('Pages read to 50%', $now['scroll'][50].'%', $now['scroll'][50], $before['scroll'][50] ?? null),
            $this->stat('Avg. engaged time per page', Format::duration($now['avg_page']), $now['avg_page'], $before['avg_page'] ?? null),
            $this->stat('Median per page', Format::duration($now['median_page']), $now['median_page'], $before['median_page'] ?? null, help: 'Estimated from the time buckets.'),
            $this->stat('Pages read to the end', $now['scroll'][100].'%', $now['scroll'][100], $before['scroll'][100] ?? null),
        ];
    }
}
