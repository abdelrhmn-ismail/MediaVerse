<?php

declare(strict_types=1);

namespace Modules\Markets\Filament\Resources\MarketInstruments\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Modules\Markets\Enums\MarketGroup;

/** Add / edit form of an instrument (opened as a modal from the list). */
class MarketInstrumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            TextInput::make('symbol')
                ->required()
                ->maxLength(40)
                ->placeholder('AAPL, EUR/USD, BTC/USD')
                ->helperText('The price provider\'s symbol (Twelve Data format).'),
            TextInput::make('name')
                ->label('Name on the site')
                ->required()
                ->maxLength(80)
                ->placeholder('Apple'),
            Select::make('group')
                ->options(MarketGroup::class)
                ->default(MarketGroup::Stocks->value)
                ->required(),
            TextInput::make('decimals')
                ->numeric()
                ->integer()
                ->minValue(0)
                ->maxValue(8)
                ->default(2)
                ->required()
                ->helperText('Digits after the decimal point (4 for currency pairs).'),
            Toggle::make('show_in_ticker')->label('Show in the ticker bar')->default(true),
            Toggle::make('is_active')->label('Active')->helperText('Off: hidden from the site and not refreshed.')->default(true),
        ]);
    }
}
