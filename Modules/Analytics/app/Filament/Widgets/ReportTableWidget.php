<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Analytics\Filament\Widgets\Concerns\ReadsPeriod;
use Modules\Analytics\Services\SiteReportService;
use Modules\Analytics\Support\Label;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One table report of the selected site for the page's date range, with share bars, the change
 * against the previous period and its own CSV download. Configured where it is used:
 *
 *   ReportTableWidget::make(['report' => 'countries', 'limit' => 15])
 */
class ReportTableWidget extends Widget
{
    use ReadsPeriod;

    protected static bool $isDiscovered = false;

    protected string $view = 'analytics::filament.widgets.report-table';

    /** A key of SiteReportService::titles(). */
    public string $report = 'pages';

    public ?string $heading = null;

    public ?string $description = null;

    public int $limit = 10;

    /** Extra input of some reports (cities: country code; article sources: article id). */
    public ?string $param = null;

    /** Take the param from the page's article picker (Articles page). */
    public bool $forSelectedArticle = false;

    /** Use the whole width of the page instead of half. */
    public bool $fullWidth = false;

    public function getColumnSpan(): int|string|array
    {
        return $this->fullWidth ? 'full' : parent::getColumnSpan();
    }

    public function download(): StreamedResponse
    {
        return app(SiteReportService::class)->csv($this->report, $this->range(), $this->param());
    }

    protected function param(): ?string
    {
        return $this->forSelectedArticle ? $this->selectedArticle() : $this->param;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $table = app(SiteReportService::class)->table($this->report, $this->range(), $this->limit, $this->param());

        return $this->viewData($table);
    }

    /**
     * @param  array{columns: array<string, array<string, mixed>>, rows: list<array<string, mixed>>}  $table
     * @return array<string, mixed>
     */
    protected function viewData(array $table): array
    {
        $barColumn = collect($table['columns'])->search(fn (array $column) => ! empty($column['bar']));
        $max = $barColumn !== false ? max(1, (int) collect($table['rows'])->max($barColumn)) : 1;

        return [
            'title' => $this->heading ?? Label::of(SiteReportService::title($this->report)),
            'columns' => array_map(fn (array $column): array => array_merge($column, [
                'label' => Label::of((string) $column['label']),
                'help' => isset($column['help']) ? Label::of((string) $column['help']) : null,
            ]), array_filter($table['columns'], fn (array $column) => empty($column['hidden']))),
            'rows' => $table['rows'],
            'barColumn' => $barColumn,
            'max' => $max,
        ];
    }
}
