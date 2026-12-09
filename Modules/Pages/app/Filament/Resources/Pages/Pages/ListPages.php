<?php

declare(strict_types=1);

namespace Modules\Pages\Filament\Resources\Pages\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Resources\Pages\ListRecords;
use Modules\Pages\Filament\Resources\Pages\PageResource;
use Modules\Pages\Services\TrustPagesService;

class ListPages extends ListRecords
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('trustPages')
                ->label(__('pages.list_pages.trust_pages'))
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('gray')
                ->tooltip(__('pages.list_pages.trust_pages_help'))
                ->action(function (): void {
                    $created = app(TrustPagesService::class)->create();
                    Notification::make()->success()->title(trans_choice('pages.list_pages.trust_pages_created', $created, ['count' => $created]))->send();
                }),
            CreateAction::make()->label(__('pages.list_pages.add_page')),
        ];
    }
}
