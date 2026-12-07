<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;

/**
 * Geography: a world map of visits. A plain inline SVG (no map library): one bubble per
 * country at its approximate centre, sized and coloured by visits, over a light grid.
 */
class WorldMapWidget extends Widget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected static ?int $sort = 1;

    protected string $view = 'analytics::filament.widgets.world-map';

    protected int|string|array $columnSpan = 'full';

    protected const WIDTH = 1000;

    protected const HEIGHT = 470;

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $countries = app(SiteReportService::class)->map($this->range(), self::WIDTH, self::HEIGHT);
        $max = max(1, (int) collect($countries)->max('visits'));
        $total = max(1, (int) collect($countries)->sum('visits'));

        $bubbles = collect($countries)
            ->filter(fn (array $country) => $country['x'] !== null && $country['visits'] > 0)
            ->map(fn (array $country) => $country + [
                'r' => round(4 + sqrt($country['visits'] / $max) * 26, 1),
                'opacity' => round(0.35 + $country['visits'] / $max * 0.55, 2),
                'share' => round($country['visits'] / $total * 100, 1),
            ])
            ->sortByDesc('visits') // big bubbles first, small ones drawn on top
            ->values()
            ->all();

        return [
            'width' => self::WIDTH,
            'height' => self::HEIGHT,
            'bubbles' => $bubbles,
            'top' => array_slice($bubbles, 0, 5),
        ];
    }
}
