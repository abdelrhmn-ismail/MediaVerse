<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Str;
use Modules\Analytics\Enums\SourceType;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Analytics\Support\Format;
use Modules\Analytics\Support\Label;

/**
 * A "top N" table for one dimension of the selected site, with share bars.
 * Configured where it is used:
 *
 *   TopListWidget::make(['heading' => __('analytics.top_list_widget.countries'), 'dimension' => 'country'])
 */
class TopListWidget extends Widget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected string $view = 'analytics::filament.widgets.top-list';

    public string $heading = '';

    public string $dimension = 'page';

    /** Column the list is ranked by: visits (visit dimensions) or page_views (pages, content items). */
    public string $metric = 'visits';

    public int $limit = 10;

    public ?string $description = null;

    /** Dimension columns that hold paths, shown in a monospace font. */
    protected const PATH_DIMENSIONS = ['page', 'landing_page', 'exit_page'];

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $rows = app(AnalyticsReportService::class)->siteTop($this->dimension, $this->range(), $this->limit, $this->metric);
        $total = max(1, (int) $rows->sum($this->metric));
        $isPath = in_array($this->dimension, self::PATH_DIMENSIONS, true);

        return [
            'metricLabel' => $this->metric === 'visits' ? __('analytics.labels.visits') : __('analytics.labels.views'),
            'isPath' => $isPath,
            'rows' => $rows->map(function (object $row) use ($total, $isPath): array {
                $value = (int) $row->{$this->metric};
                $visits = (int) ($row->visits ?: $row->page_views);

                return [
                    'label' => $this->label((string) $row->value, $row->label),
                    'sub' => $isPath && filled($row->label) ? (string) $row->value : null,
                    'value' => Format::count($value),
                    'share' => round($value / $total * 100, 1),
                    'visitors' => Format::count((int) $row->visitors),
                    'engaged' => Format::duration($visits > 0 ? (int) round($row->engaged_seconds / $visits) : 0),
                ];
            })->all(),
        ];
    }

    protected function label(string $value, ?string $label): string
    {
        return match ($this->dimension) {
            'source_type' => SourceType::tryFrom($value)?->getLabel() ?? $value,
            'country' => trim($this->flag($value).' '.($label ?: $value)),
            'device_type', 'language' => Label::of(Str::headline($value)),
            default => $label ?: $value,
        };
    }

    /** "EG" → 🇪🇬 */
    protected function flag(string $countryCode): string
    {
        if (strlen($countryCode) !== 2) {
            return '';
        }

        return implode('', array_map(
            fn (string $char) => mb_chr(0x1F1E6 + ord($char) - ord('A')),
            str_split(strtoupper($countryCode)),
        ));
    }
}
