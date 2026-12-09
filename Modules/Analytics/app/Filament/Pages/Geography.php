<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\CitiesWidget;
use Modules\Analytics\Filament\Widgets\ReportTableWidget;
use Modules\Analytics\Filament\Widgets\WorldMapWidget;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;

/** Step 2: where visitors are: world map, countries, then cities of a country. */
class Geography extends AnalyticsPage
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.geography';

    protected static ?string $slug = 'analytics/geography';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 2;

    protected function exportReports(): array
    {
        return ['countries', 'cities', 'languages'];
    }

    public function getWidgets(): array
    {
        return [
            WorldMapWidget::class,
            ReportTableWidget::make(['report' => 'countries', 'limit' => 25]),
            CitiesWidget::make(['limit' => 25]),
        ];
    }
}
