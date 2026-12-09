<?php

declare(strict_types=1);

namespace Modules\Markets\Filament\Resources\MarketInstruments;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Markets\Filament\Resources\MarketInstruments\Pages\ListMarketInstruments;
use Modules\Markets\Filament\Resources\MarketInstruments\Schemas\MarketInstrumentForm;
use Modules\Markets\Filament\Resources\MarketInstruments\Tables\MarketInstrumentsTable;
use Modules\Markets\Models\MarketInstrument;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedResource;

/**
 * The instruments the site shows in its ticker bar, home overview and /markets page,
 * with their latest prices. Turned on per site in Settings › Markets.
 */
class MarketInstrumentResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'markets.market_instrument';

    protected static ?string $model = MarketInstrument::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $slug = 'markets';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 60;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    public static function form(Schema $schema): Schema
    {
        return MarketInstrumentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MarketInstrumentsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMarketInstruments::route('/'),
        ];
    }
}
