<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;

/** Time on site: share of page views read to 25 / 50 / 75 / 100 %, against the previous period. */
class ScrollDepthChart extends ChartWidget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 3;

    public function getHeading(): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        return __('analytics.scroll_depth_chart.how_far_pages_read');
    }

    protected ?string $maxHeight = '280px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $report = app(SiteReportService::class)->timeOnSite($this->range());
        $datasets = [['label' => __('analytics.scroll_depth_chart.period'), 'data' => array_values($report['current']['scroll']), 'backgroundColor' => '#f59e0b']];

        if ($report['previous'] !== null) {
            $datasets[] = ['label' => __('analytics.scroll_depth_chart.previous_period'), 'data' => array_values($report['previous']['scroll']), 'backgroundColor' => '#fcd34d'];
        }

        return [
            'datasets' => $datasets,
            'labels' => array_map(fn (int $level) => "{$level}%", array_keys($report['current']['scroll'])),
        ];
    }

    protected function getOptions(): array
    {
        return ['scales' => ['y' => ['min' => 0, 'max' => 100]]];
    }
}
