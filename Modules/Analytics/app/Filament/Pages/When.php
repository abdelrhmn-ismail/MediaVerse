<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\HeatmapWidget;
use Modules\Analytics\Filament\Widgets\ReportTableWidget;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;

/** Step 7: when visitors come: weekday × hour heat map and the best hours to publish. */
class When extends AnalyticsPage
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.when';

    protected static ?string $slug = 'analytics/when';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 7;

    protected function exportReports(): array
    {
        return ['heatmap', 'hours'];
    }

    public function getWidgets(): array
    {
        return [
            HeatmapWidget::class,
            ReportTableWidget::make(['report' => 'hours', 'limit' => 24]),
        ];
    }
}
