<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets\Concerns;

use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Analytics\Support\Format;

trait BuildsStats
{
    /**
     * A stat card with the change from the previous period.
     *
     * @param  bool  $lowerIsBetter  e.g. bounce rate
     * @param  list<int>  $chart
     */
    protected function stat(string $label, string $value, int|float $current, int|float $previous, bool $lowerIsBetter = false, array $chart = []): Stat
    {
        $stat = Stat::make($label, $value);
        $change = Format::change($current, $previous);

        if ($change !== null) {
            $up = $change >= 0;
            $good = $lowerIsBetter ? ! $up : $up;

            $stat = $stat
                ->description(($up ? '+' : '').$change.'% vs previous period')
                ->descriptionIcon($up ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($change == 0 ? 'gray' : ($good ? 'success' : 'danger'));
        } else {
            $stat = $stat->description('No data for the previous period');
        }

        return $chart !== [] ? $stat->chart($chart) : $stat;
    }
}
