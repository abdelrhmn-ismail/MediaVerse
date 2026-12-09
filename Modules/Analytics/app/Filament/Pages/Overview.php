<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\NewVsReturningChart;
use Modules\Analytics\Filament\Widgets\OverviewStatsWidget;
use Modules\Analytics\Filament\Widgets\ReportTableWidget;
use Modules\Analytics\Filament\Widgets\SourcesChart;
use Modules\Analytics\Filament\Widgets\TrafficCompareChart;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;

/** Step 1: the site's headline numbers for any date range, compared with the previous period. */
class Overview extends AnalyticsPage
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.overview';

    protected static ?string $slug = 'analytics/overview';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static ?int $navigationSort = 0;

    protected function exportReports(): array
    {
        return ['daily', 'source_types', 'pages', 'countries'];
    }

    public function getWidgets(): array
    {
        return [
            OverviewStatsWidget::class,
            TrafficCompareChart::class,
            NewVsReturningChart::class,
            SourcesChart::class,
            ReportTableWidget::make(['report' => 'daily', 'limit' => 400, 'heading' => __('analytics.overview.day_day'), 'fullWidth' => true]),
        ];
    }
}
