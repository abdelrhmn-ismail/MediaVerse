<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\DevicesChart;
use Modules\Analytics\Filament\Widgets\ReportTableWidget;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;

/** Step 6: what visitors use: devices, browsers, operating systems, screens, languages. */
class Technology extends AnalyticsPage
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.technology';

    protected static ?string $slug = 'analytics/technology';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static ?int $navigationSort = 6;

    protected function exportReports(): array
    {
        return ['devices', 'browsers', 'operating_systems', 'screen_sizes', 'screens', 'languages'];
    }

    public function getWidgets(): array
    {
        return [
            DevicesChart::class,
            ReportTableWidget::make(['report' => 'devices']),
            ReportTableWidget::make(['report' => 'browsers']),
            ReportTableWidget::make(['report' => 'operating_systems']),
            ReportTableWidget::make(['report' => 'screen_sizes']),
            ReportTableWidget::make(['report' => 'screens']),
            ReportTableWidget::make(['report' => 'languages']),
        ];
    }
}
