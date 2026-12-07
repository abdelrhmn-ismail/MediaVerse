<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;

/** When: average visits per weekday and hour as a heat map, and the best hours to publish. */
class HeatmapWidget extends Widget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected string $view = 'analytics::filament.widgets.heatmap';

    protected int|string|array $columnSpan = 'full';

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $heatmap = app(SiteReportService::class)->heatmap($this->range());
        $max = max(0.1, $heatmap['max']);
        $rows = [];

        foreach ($heatmap['grid'] as $weekday => $hours) {
            $rows[] = [
                'day' => SiteReportService::WEEKDAYS[$weekday],
                'cells' => array_map(fn (float $visits) => ['visits' => $visits, 'alpha' => round($visits / $max, 2)], $hours),
            ];
        }

        return [
            'rows' => $rows,
            'best' => $heatmap['best'],
            'bestHours' => $heatmap['bestHours'],
            'timezone' => (string) config('app.timezone'),
            'empty' => $heatmap['max'] <= 0,
        ];
    }
}
