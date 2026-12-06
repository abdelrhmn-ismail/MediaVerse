<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\DevicesChart;
use Modules\Analytics\Filament\Widgets\NewVsReturningChart;
use Modules\Analytics\Filament\Widgets\TopListWidget;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;

/** Who the visitors are: location, device, language. */
class Audience extends AnalyticsPage
{
    use RequiresSelectedSite;

    protected static ?string $slug = 'analytics/audience';

    protected static ?string $title = 'Audience';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 3;

    public function getWidgets(): array
    {
        return [
            NewVsReturningChart::class,
            DevicesChart::class,
            TopListWidget::make(['heading' => 'Countries', 'dimension' => 'country']),
            TopListWidget::make(['heading' => 'Cities', 'dimension' => 'city']),
            TopListWidget::make(['heading' => 'Browsers', 'dimension' => 'browser']),
            TopListWidget::make(['heading' => 'Operating systems', 'dimension' => 'os']),
            TopListWidget::make(['heading' => 'Languages', 'dimension' => 'language']),
            TopListWidget::make(['heading' => 'Device types', 'dimension' => 'device_type']),
        ];
    }
}
