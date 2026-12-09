<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Sites\Services\SiteContext;

/** All sites: page views per day, one line per site. */
class AllSitesTrafficChart extends ChartWidget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 2;

    public function getHeading(): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        return __('analytics.all_sites_traffic_chart.page_views_per_site');
    }

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '320px';

    protected const PALETTE = ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#8b5cf6', '#ec4899', '#64748b'];

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $service = app(AnalyticsReportService::class);
        $range = $this->range();
        [$from, $to] = [$range->from, $range->to];
        $series = $service->allSitesOverview($range)['series'];

        $labels = [];
        for ($day = $from; $day->lte($to); $day = $day->addDay()) {
            $labels[] = $day->format('M j');
        }

        $datasets = app(SiteContext::class)->switchableSites()->values()->map(function ($site, int $i) use ($series, $labels) {
            $color = self::PALETTE[$i % count(self::PALETTE)];
            $days = $series->get($site->id);

            return [
                'label' => $site->name,
                'data' => $days ? $days->pluck('page_views')->values()->all() : array_fill(0, count($labels), 0),
                'borderColor' => $color,
                'backgroundColor' => $color,
                'tension' => 0.3,
            ];
        })->all();

        return ['datasets' => $datasets, 'labels' => $labels];
    }
}
