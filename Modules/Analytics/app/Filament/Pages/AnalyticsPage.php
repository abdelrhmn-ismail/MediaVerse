<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Panel;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Modules\Analytics\Data\DateRange;
use Modules\Analytics\Services\RollupService;
use Modules\Analytics\Services\SiteReportService;
use Modules\Analytics\Support\Label;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Base for the analytics pages: one date-range filter shared by every widget on the page
 * (preset or custom dates, "compare to previous period"), a CSV export of the page's
 * reports, and a "Refresh numbers" action (the widgets read daily roll-ups, built hourly).
 */
abstract class AnalyticsPage extends BaseDashboard
{
    use HasFiltersForm;

    protected static string|UnitEnum|null $navigationGroup = 'Analytics';

    public static function getRoutePath(Panel $panel): string
    {
        return '/'.static::getSlug($panel);
    }

    /**
     * Reports of this page that can be downloaded as CSV (keys of SiteReportService::titles()).
     *
     * @return list<string>
     */
    protected function exportReports(): array
    {
        return [];
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components($this->filterComponents());
    }

    /**
     * Fields of the shared filter. Pages may add their own (e.g. the article picker).
     *
     * @return list<\Filament\Schemas\Components\Component|\Filament\Forms\Components\Field>
     */
    protected function filterComponents(): array
    {
        return [
            Select::make('period')
                ->label(__('analytics.analytics_page.date_range'))
                ->options(array_map(Label::of(...), DateRange::PRESETS))
                ->default(DateRange::DEFAULT)
                ->selectablePlaceholder(false),
            DatePicker::make('from')
                ->label(__('analytics.analytics_page.from'))
                ->native(false)
                ->maxDate(now())
                ->visible(fn (Get $get): bool => $get('period') === 'custom'),
            DatePicker::make('to')
                ->label(__('analytics.analytics_page.to'))
                ->native(false)
                ->maxDate(now())
                ->visible(fn (Get $get): bool => $get('period') === 'custom'),
            Toggle::make('compare')
                ->label(__('analytics.analytics_page.compare_previous_period'))
                ->default(true)
                ->inline(false),
        ];
    }

    public function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 2];
    }

    /** The range chosen in the filter. */
    public function range(): DateRange
    {
        return DateRange::fromFilters($this->filters);
    }

    public function getSubheading(): ?string
    {
        $range = $this->range();

        return $range->label().($range->compare ? ' · '.__('analytics.analytics_page.compared_with', ['period' => $range->previous()->label()]) : '');
    }

    /** CSV of one of the page's reports. */
    protected function export(string $report): StreamedResponse
    {
        return app(SiteReportService::class)->csv($report, $this->range());
    }

    protected function getHeaderActions(): array
    {
        $reports = $this->exportReports();

        return array_values(array_filter([
            $reports === [] ? null : Action::make('export')
                ->label(__('analytics.analytics_page.export_csv'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->schema([
                    Select::make('report')
                        ->label(__('analytics.analytics_page.report'))
                        ->options(array_combine($reports, array_map(fn (string $report) => Label::of(SiteReportService::title($report)), $reports)))
                        ->default($reports[0])
                        ->required()
                        ->selectablePlaceholder(false),
                ])
                ->modalSubmitActionLabel(__('analytics.analytics_page.download'))
                ->action(fn (array $data): StreamedResponse => $this->export((string) $data['report'])),
            Action::make('refresh')
                ->label(__('analytics.analytics_page.refresh_numbers'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->tooltip(__('analytics.analytics_page.rebuild_today_s_yesterday_s_numbers'))
                ->action(function (RollupService $rollup): void {
                    $rollup->rollupSites([Carbon::today(), Carbon::yesterday()], tenant('id'));

                    Notification::make()->success()->title(__('analytics.analytics_page.numbers_refreshed'))->send();

                    $this->redirect(static::getUrl(), navigate: true);
                }),
        ]));
    }
}
