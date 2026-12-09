<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets\Concerns;

use Filament\Widgets\StatsOverviewWidget\Stat;
use Modules\Analytics\Support\Format;

trait BuildsStats
{
    /**
     * A stat card with the change from the previous period ($previous null: not compared).
     *
     * @param  bool  $lowerIsBetter  e.g. bounce rate
     * @param  list<int>  $chart
     */
    protected function stat(string $label, string $value, int|float $current, int|float|null $previous, bool $lowerIsBetter = false, array $chart = [], ?string $help = null): Stat
    {
        $stat = Stat::make($label, $value);

        if ($help !== null) {
            $stat = $stat->extraAttributes(['title' => $help]);
        }

        if ($previous === null) {
            return $chart !== [] ? $stat->chart($chart) : $stat;
        }

        $change = Format::change($current, $previous);

        if ($change !== null) {
            $up = $change >= 0;
            $good = $lowerIsBetter ? ! $up : $up;

            $stat = $stat
                ->description(__('analytics.stats.vs_previous', ['change' => ($up ? '+' : '').$change]))
                ->descriptionIcon($up ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down')
                ->color($change == 0 ? 'gray' : ($good ? 'success' : 'danger'));
        } else {
            $stat = $stat->description(__('analytics.builds_stats.no_data_previous_period'));
        }

        return $chart !== [] ? $stat->chart($chart) : $stat;
    }
}
