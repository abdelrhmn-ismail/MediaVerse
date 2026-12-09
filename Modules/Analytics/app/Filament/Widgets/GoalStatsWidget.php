<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Analytics\Filament\Widgets\Concerns\BuildsStats;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;
use Modules\Analytics\Support\Format;

/** Goals: how often each goal was reached, its conversion rate and the change against the previous period. */
class GoalStatsWidget extends StatsOverviewWidget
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
        return array_values(array_map(function (array $goal): Stat {
            $stat = $this->stat($goal['label'], Format::count($goal['events']), $goal['events'], $goal['previous']['events'] ?? null);

            // Keep the change line, add the conversion rate under it.
            $rate = __('analytics.goal_stats.rate', ['rate' => $goal['rate']]);

            return $goal['previous'] !== null ? $stat->description($stat->getDescription().' · '.$rate) : $stat->description($rate);
        }, app(SiteReportService::class)->goals($this->range())));
    }
}
