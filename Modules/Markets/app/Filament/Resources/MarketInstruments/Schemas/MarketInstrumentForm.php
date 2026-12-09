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
                ->placeholder(__('markets.market_instrument_form.aapl_eur_usd_btc_usd'))
                ->helperText(__('markets.market_instrument_form.price_provider_s_symbol_twelve_data')),
            TextInput::make('name')
                ->label(__('markets.market_instrument_form.name_site'))
                ->required()
                ->maxLength(80)
                ->placeholder(__('markets.market_instrument_form.apple')),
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
                ->helperText(__('markets.market_instrument_form.digits_after_decimal_point_4_currency')),
            Toggle::make('show_in_ticker')->label(__('markets.market_instrument_form.show_ticker_bar'))->default(true),
            Toggle::make('is_active')->label(__('markets.market_instrument_form.active'))->helperText(__('markets.market_instrument_form.off_hidden_site_not_refreshed'))->default(true),
        ]);
    }
}
