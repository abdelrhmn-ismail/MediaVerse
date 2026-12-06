<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\SourcesChart;
use Modules\Analytics\Filament\Widgets\TopListWidget;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;

/** Where visitors come from. */
class Acquisition extends AnalyticsPage
{
    use RequiresSelectedSite;

    protected static ?string $slug = 'analytics/acquisition';

    protected static ?string $title = 'Acquisition';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowTrendingUp;

    protected static ?int $navigationSort = 2;

    public function getWidgets(): array
    {
        return [
            SourcesChart::class,
            TopListWidget::make(['heading' => 'Source types', 'dimension' => 'source_type']),
            TopListWidget::make(['heading' => 'Referrers', 'dimension' => 'referrer_host']),
            TopListWidget::make(['heading' => 'Search engines', 'dimension' => 'search_engine']),
            TopListWidget::make(['heading' => 'Social networks', 'dimension' => 'social_network']),
            TopListWidget::make(['heading' => 'UTM sources', 'dimension' => 'utm_source']),
            TopListWidget::make(['heading' => 'Campaigns', 'dimension' => 'utm_campaign']),
            TopListWidget::make(['heading' => 'Landing pages', 'dimension' => 'landing_page']),
        ];
    }
}
