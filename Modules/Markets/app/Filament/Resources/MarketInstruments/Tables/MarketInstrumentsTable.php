<?php

declare(strict_types=1);

namespace Modules\Markets\Filament\Resources\MarketInstruments\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Markets\Enums\MarketGroup;
use Modules\Markets\Models\MarketInstrument;
use Modules\Markets\Services\MarketService;
use Modules\Seo\Filament\ActionErrors;

class MarketInstrumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('symbol')->searchable()->weight('bold'),
                TextColumn::make('name')->searchable(),
                TextColumn::make('group')->badge(),
                TextColumn::make('price')
                    ->numeric(fn (MarketInstrument $record): int => $record->decimals)
                    ->placeholder('No price yet')
                    ->alignEnd(),
                TextColumn::make('change_percent')
                    ->label('Change')
                    ->formatStateUsing(fn (?float $state): string => ($state > 0 ? '+' : '').number_format((float) $state, 2).'%')
                    ->color(fn (?float $state): string => match (true) {
                        $state > 0 => 'success',
                        $state < 0 => 'danger',
                        default => 'gray',
                    })
                    ->placeholder('—')
                    ->alignEnd(),
                TextColumn::make('quoted_at')->label('Quoted')->since()->placeholder('—'),
                IconColumn::make('is_active')->label('Active')->boolean(),
                IconColumn::make('show_in_ticker')->label('Ticker')->boolean(),
            ])
            ->filters([
                SelectFilter::make('group')->options(MarketGroup::class),
            ])
            // Drag and drop sets the display order (ListMarketInstruments saves it through MarketService).
            ->reorderable('position')
            ->defaultSort('position')
            ->paginated(false)
            ->emptyStateHeading('No instruments yet')
            ->emptyStateDescription('Click "Add default instruments" for indices, stocks, currencies, commodities and crypto, or add your own.')
            ->recordActions([
                TableActions::menu([
                    EditAction::make()
                        ->using(fn (MarketInstrument $record, array $data, EditAction $action) => ActionErrors::run($action, fn () => app(MarketService::class)->update($record, $data))),
                    DeleteAction::make()
                        ->using(fn (MarketInstrument $record) => app(MarketService::class)->delete($record)),
                ]),
            ]);
    }
}
