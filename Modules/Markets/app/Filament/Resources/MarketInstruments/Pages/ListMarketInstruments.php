<?php

declare(strict_types=1);

namespace Modules\Markets\Filament\Resources\MarketInstruments\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Modules\Markets\Filament\Pages\MarketSettings;
use Modules\Markets\Filament\Resources\MarketInstruments\MarketInstrumentResource;
use Modules\Markets\Services\MarketService;
use Modules\Seo\Filament\ActionErrors;

class ListMarketInstruments extends ListRecords
{
    protected static string $resource = MarketInstrumentResource::class;

    public function getSubheading(): ?string
    {
        $markets = app(MarketService::class);
        $state = $markets->isEnabled() ? 'shown on the site' : 'not shown on the site (turn them on in Settings › Markets)';

        return 'Prices from '.$markets->providerName().', '.$state.'.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('Refresh prices now')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (MarketService $markets): void {
                    $count = $markets->refresh();

                    $count > 0
                        ? Notification::make()->success()->title("{$count} prices updated")->send()
                        : Notification::make()->warning()->title('No prices updated')->body('Check the provider settings and the log; the old prices are kept.')->send();
                }),

            Action::make('installDefaults')
                ->label('Add default instruments')
                ->icon(Heroicon::OutlinedSparkles)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Adds the main indices, stocks, currencies, commodities and crypto this site does not have yet, then fetches their prices.')
                ->action(function (MarketService $markets): void {
                    $added = $markets->installDefaults();
                    $markets->refresh();

                    Notification::make()->success()->title($added > 0 ? "{$added} instruments added" : 'Every default instrument is already here')->send();
                }),

            Action::make('settings')
                ->label('Settings')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->url(fn (): string => MarketSettings::getUrl()),

            CreateAction::make()
                ->label('Add instrument')
                ->using(fn (array $data, CreateAction $action) => ActionErrors::run($action, fn () => app(MarketService::class)->create($data))),
        ];
    }

    /**
     * Drag and drop: the new order goes through MarketService (positions saved, site cache flushed).
     *
     * @param  array<int|string>  $order
     */
    public function reorderTable(array $order, int|string|null $draggedRecordKey = null): void
    {
        if (! $this->getTable()->isReorderable()) {
            return;
        }

        app(MarketService::class)->reorder(array_values($order));
    }
}
