<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

class DevicesChart extends BreakdownChart
{
    protected static ?int $sort = 5;

    protected ?string $heading = 'Devices';

    protected function dimension(): string
    {
        return 'device_type';
    }
}
