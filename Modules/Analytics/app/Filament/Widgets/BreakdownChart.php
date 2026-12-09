<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use Illuminate\Support\Str;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;
use Modules\Analytics\Support\Label;

/**
 * Selected site: a doughnut of visits split by one visit dimension (source, device, ...).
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
        return $label ?: Label::of(Str::headline($value));
    }

    protected function color(string $value, int $index): string
    {
        return self::PALETTE[$index % count(self::PALETTE)];
    }

    protected function getData(): array
    {
        $report = array_search($this->dimension(), array_map(fn (array $definition) => $definition[0], SiteReportService::VISIT_REPORTS), true);
        $rows = collect($report !== false ? app(SiteReportService::class)->table($report, $this->range(), 8)['rows'] : [])->values();

        return [
            'datasets' => [[
                'data' => $rows->pluck('visits')->map(fn ($v) => (int) $v)->all(),
                'backgroundColor' => $rows->map(fn (array $row, int $i) => $this->color((string) $row['_value'], $i))->all(),
            ]],
            'labels' => $rows->map(fn (array $row) => $this->label((string) $row['_value'], (string) $row['name']))->all(),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'scales' => ['x' => ['display' => false], 'y' => ['display' => false]]];
    }
}
