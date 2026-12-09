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
            Tab::make('Markets')->icon(Heroicon::OutlinedChartBar)->schema([
                Section::make('Market prices')
                    ->description('Prices come from '.$markets->providerName().($markets->isDemo() ? ' (made-up prices, labelled "Demo prices" on the site)' : '').' and are refreshed every '.(int) config('markets.refresh_minutes', 15).' minutes.')
                    ->schema([
                        Toggle::make('markets.enabled')
                            ->label('Show market prices on this site')
                            ->helperText('Off: no ticker, no markets section and no /markets page.'),
                        Toggle::make('markets.ticker')
                            ->label('Ticker bar on every page'),
                        Toggle::make('markets.page')
                            ->label('Markets page (/markets)')
                            ->helperText('The home page markets section links to it.'),
                    ]),
            ]),
        ];
    }
}
