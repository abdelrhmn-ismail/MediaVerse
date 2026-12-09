<?php

declare(strict_types=1);

namespace Modules\Newsletter\Filament\Resources\Subscribers\Tables;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Newsletter\Models\Subscriber;
use Modules\Newsletter\Services\NewsletterService;

class SubscribersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->searchable()->sortable()->copyable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('source')->label(__('newsletter.subscribers_table.signed_up'))->placeholder('—')->limit(40)->toggleable(),
                TextColumn::make('subscribed_at')->label(__('newsletter.subscribers_table.subscribed'))->since()->sortable(),
                TextColumn::make('unsubscribed_at')->label(__('newsletter.subscribers_table.unsubscribed'))->since()->placeholder('—')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('subscribed_at', 'desc')
            ->emptyStateHeading(__('newsletter.subscribers_table.no_subscribers_yet'))
            ->emptyStateDescription(__('newsletter.subscribers_table.readers_sign_up_newsletter_box_footer'))
            ->recordActions([
                TableActions::menu([
                    Action::make('openUnsubscribeLink')
                        ->label(__('newsletter.subscribers_table.unsubscribe_link'))
                        ->icon(Heroicon::OutlinedLink)
                        ->color('gray')
                        ->url(fn (Subscriber $record) => app(NewsletterService::class)->unsubscribeUrl($record))
                        ->openUrlInNewTab()
                        ->visible(fn (Subscriber $record) => $record->isSubscribed()),
                    Action::make('unsubscribe')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (Subscriber $record) => $record->isSubscribed())
                        ->action(fn (Subscriber $record) => app(NewsletterService::class)->unsubscribe($record)),
                    DeleteAction::make()->using(fn (Subscriber $record) => app(NewsletterService::class)->delete($record)),
                ]),
            ]);
    }
}
