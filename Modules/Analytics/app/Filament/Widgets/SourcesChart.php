<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Modules\Analytics\Enums\SourceType;

class SourcesChart extends BreakdownChart
{
    protected static ?int $sort = 4;

    public function getHeading(): string|\Illuminate\Contracts\Support\Htmlable|null
    {
        return __('analytics.sources_chart.traffic_sources');
    }

    protected function dimension(): string
    {
        return 'source_type';
    }

    protected function label(string $value, ?string $label): string
    {
        return SourceType::tryFrom($value)?->getLabel() ?? parent::label($value, $label);
    }

    protected function color(string $value, int $index): string
    {
        return SourceType::tryFrom($value)?->chartColor() ?? parent::color($value, $index);
    }
}
