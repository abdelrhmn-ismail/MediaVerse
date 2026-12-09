<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;

/** Analytics → Overview: visitors and page views over the range, with the previous period as a dashed line. */
class TrafficCompareChart extends ChartWidget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    public function getHeading(): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        return __('analytics.traffic_compare_chart.traffic');
    }

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $report = app(SiteReportService::class)->overview($this->range());

        $datasets = [
            ['label' => __('analytics.traffic_compare_chart.page_views'), 'data' => $report['series']['page_views'], 'borderColor' => '#6366f1', 'backgroundColor' => 'rgba(99,102,241,0.1)', 'fill' => true, 'tension' => 0.3],
            ['label' => __('analytics.traffic_compare_chart.visitors'), 'data' => $report['series']['visitors'], 'borderColor' => '#10b981', 'backgroundColor' => 'transparent', 'tension' => 0.3],
        ];

        if ($report['previousSeries'] !== []) {
            $datasets[] = ['label' => __('analytics.traffic_compare_chart.page_views_previous_period'), 'data' => $report['previousSeries']['page_views'], 'borderColor' => '#a5b4fc', 'backgroundColor' => 'transparent', 'borderDash' => [6, 4], 'pointRadius' => 0, 'tension' => 0.3];
            $datasets[] = ['label' => __('analytics.traffic_compare_chart.visitors_previous_period'), 'data' => $report['previousSeries']['visitors'], 'borderColor' => '#6ee7b7', 'backgroundColor' => 'transparent', 'borderDash' => [6, 4], 'pointRadius' => 0, 'tension' => 0.3];
        }

        return ['datasets' => $datasets, 'labels' => $report['labels']];
    }
}
