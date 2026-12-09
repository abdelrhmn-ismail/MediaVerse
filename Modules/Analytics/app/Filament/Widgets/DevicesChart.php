<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

class DevicesChart extends BreakdownChart
{
    protected static ?int $sort = 5;

    public function getHeading(): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        return __('analytics.devices_chart.devices');
    }

    protected function dimension(): string
    {
        return 'device_type';
    }
}
