<?php

declare(strict_types=1);

namespace Modules\Newsletter\Filament\Resources\Subscribers\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Modules\Newsletter\Enums\SubscriberStatus;
use Modules\Newsletter\Filament\Resources\Subscribers\SubscriberResource;
use Modules\Newsletter\Services\NewsletterService;

class ListSubscribers extends ListRecords
{
    protected static string $resource = SubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('exportSubscribed')
                    ->label('Subscribed only')
                    ->action(fn (NewsletterService $newsletter) => $newsletter->csv()),
                Action::make('exportAll')
                    ->label('Everyone (with unsubscribed)')
                    ->action(fn (NewsletterService $newsletter) => $newsletter->csv(all: true)),
            ])
                ->label('Export CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->button(),

            Action::make('add')
                ->label('Add subscriber')
                ->icon(Heroicon::OutlinedPlus)
                ->schema([
                    TextInput::make('email')->label('Email')->email()->required()->maxLength(254),
                ])
                ->action(function (array $data, NewsletterService $newsletter): void {
                    $newsletter->subscribe($data['email'], 'admin');
                    Notification::make()->success()->title('Subscriber added')->send();
                }),
        ];
    }

    /** @var array{subscribed: int, unsubscribed: int}|null */
    private ?array $counts = null;

    public function getTabs(): array
    {
        // Filament builds the tabs before it checks access, so the counts load lazily.
        $count = fn (string $status): int => ($this->counts ??= app(NewsletterService::class)->counts())[$status];

        return [
            'subscribed' => Tab::make('Subscribed')
                ->badge(fn (): int => $count('subscribed'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SubscriberStatus::Subscribed)),
            'unsubscribed' => Tab::make('Unsubscribed')
                ->badge(fn (): int => $count('unsubscribed'))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', SubscriberStatus::Unsubscribed)),
            'all' => Tab::make('All'),
        ];
    }
}
