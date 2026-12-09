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
        return __($markets->isEnabled() ? 'markets.list_market_instruments.subheading_on' : 'markets.list_market_instruments.subheading_off', ['provider' => $markets->providerName()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label(__('markets.list_market_instruments.refresh_prices_now'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (MarketService $markets): void {
                    $count = $markets->refresh();

                    $count > 0
                        ? Notification::make()->success()->title(trans_choice('markets.list_market_instruments.updated', $count, ['count' => $count]))->send()
                        : Notification::make()->warning()->title(__('markets.list_market_instruments.no_prices_updated'))->body(__('markets.list_market_instruments.check_provider_settings_log_old_prices'))->send();
                }),

            Action::make('installDefaults')
                ->label(__('markets.list_market_instruments.add_default_instruments'))
                ->icon(Heroicon::OutlinedSparkles)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription(__('markets.list_market_instruments.adds_main_indices_stocks_currencies_commodities'))
                ->action(function (MarketService $markets): void {
                    $added = $markets->installDefaults();
                    $markets->refresh();

                    Notification::make()->success()->title($added > 0 ? trans_choice('markets.list_market_instruments.added', $added, ['count' => $added]) : __('markets.list_market_instruments.all_there'))->send();
                }),

            Action::make('settings')
                ->label(__('markets.list_market_instruments.settings'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->url(fn (): string => MarketSettings::getUrl()),

            CreateAction::make()
                ->label(__('markets.list_market_instruments.add_instrument'))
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
