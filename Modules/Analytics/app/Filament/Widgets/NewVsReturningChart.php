<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\AnalyticsReportService;

class NewVsReturningChart extends ChartWidget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    public function getHeading(): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        return __('analytics.new_vs_returning_chart.new_vs_returning_visits');
    }

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $now = app(AnalyticsReportService::class)->siteOverview($this->range())['current'];
        $new = (int) $now['new_visitors'];

        return [
            'datasets' => [['data' => [$new, max(0, $now['visits'] - $new)], 'backgroundColor' => ['#10b981', '#6366f1']]],
            'labels' => ['New', 'Returning'],
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
