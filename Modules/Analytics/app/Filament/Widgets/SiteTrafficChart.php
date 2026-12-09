<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\AnalyticsReportService;

/** Selected site: page views and visitors per day. */
class SiteTrafficChart extends ChartWidget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 3;

    public function getHeading(): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        return __('analytics.site_traffic_chart.traffic');
    }

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '300px';

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $series = app(AnalyticsReportService::class)->siteOverview($this->range())['series'];

        return [
            'datasets' => [
                ['label' => __('analytics.site_traffic_chart.page_views'), 'data' => $series->pluck('page_views')->values()->all(), 'borderColor' => '#6366f1', 'backgroundColor' => 'rgba(99,102,241,0.1)', 'fill' => true, 'tension' => 0.3],
                ['label' => __('analytics.site_traffic_chart.visitors'), 'data' => $series->pluck('visitors')->values()->all(), 'borderColor' => '#10b981', 'backgroundColor' => 'transparent', 'tension' => 0.3],
            ],
            'labels' => $series->keys()->map(fn (string $day) => CarbonImmutable::parse($day)->format('M j'))->all(),
        ];
    }
}
