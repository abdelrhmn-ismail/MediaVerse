<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Str;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\AnalyticsReportService;

/**
 * Selected site: a doughnut of visits split by one dimension (source, device, ...).
 */
abstract class BreakdownChart extends ChartWidget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected ?string $maxHeight = '260px';

    protected const PALETTE = ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#06b6d4', '#8b5cf6', '#64748b'];

    abstract protected function dimension(): string;

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function label(string $value, ?string $label): string
    {
        return $label ?: Str::headline($value);
    }

    protected function color(string $value, int $index): string
    {
        return self::PALETTE[$index % count(self::PALETTE)];
    }

    protected function getData(): array
    {
        $rows = app(AnalyticsReportService::class)->siteTop($this->dimension(), $this->period(), 7, 'visits')->values();

        return [
            'datasets' => [[
                'data' => $rows->pluck('visits')->map(fn ($v) => (int) $v)->all(),
                'backgroundColor' => $rows->map(fn ($row, int $i) => $this->color((string) $row->value, $i))->all(),
            ]],
            'labels' => $rows->map(fn ($row) => $this->label((string) $row->value, $row->label))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
