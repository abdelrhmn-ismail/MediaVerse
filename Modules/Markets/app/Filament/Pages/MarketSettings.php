<?php

declare(strict_types=1);

namespace Modules\Markets\Filament\Pages;

use BackedEnum;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Modules\Markets\Services\MarketService;
use Modules\Sites\Filament\Pages\SettingsPage;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Markets on / off for the selected site, and which parts show: the ticker bar and the /markets page.
 * (The home overview of a theme shows whenever markets are on.) Instruments: Content › Markets.
 */
class MarketSettings extends SettingsPage
{
    use TranslatedPage;

    protected static string $lang = 'markets.market_settings';

    protected static ?string $slug = 'market-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 40;

    protected function tabs(): array
    {
        $markets = app(MarketService::class);

        return [
            Tab::make('Markets')->label(__('markets.market_settings.markets'))->icon(Heroicon::OutlinedChartBar)->schema([
                Section::make(__('markets.market_settings.market_prices'))
                    ->description(__($markets->isDemo() ? 'markets.market_settings.source_demo' : 'markets.market_settings.source', ['provider' => $markets->providerName(), 'minutes' => (int) config('markets.refresh_minutes', 15)]))
                    ->schema([
                        Toggle::make('markets.enabled')
                            ->label(__('markets.market_settings.show_market_prices_site'))
                            ->helperText(__('markets.market_settings.off_no_ticker_no_markets_section')),
                        Toggle::make('markets.ticker')
                            ->label(__('markets.market_settings.ticker_bar_every_page')),
                        Toggle::make('markets.page')
                            ->label(__('markets.market_settings.markets_page_markets'))
                            ->helperText(__('markets.market_settings.home_page_markets_section_links')),
                    ]),
            ]),
        ];
    }
}
