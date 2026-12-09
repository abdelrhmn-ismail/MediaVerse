<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\Events\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Modules\Newsroom\Filament\Resources\Events\EventResource;
use Modules\Newsroom\Services\EventService;
use Modules\Seo\Filament\ActionErrors;

class ListEvents extends ListRecords
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label(__('newsroom.list_events.import'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => app(EventService::class)->feeds() !== [])
                ->action(function (): void {
                    $r = app(EventService::class)->import();

                    Notification::make()
                        ->title(__('newsroom.list_events.imported', ['added' => $r['added'], 'updated' => $r['updated']]))
                        ->body($r['errors'] !== [] ? implode(' ', $r['errors']) : null)
                        ->{$r['errors'] !== [] ? 'warning' : 'success'}()
                        ->send();
                }),
            CreateAction::make()
                ->label(__('newsroom.list_events.add'))
                ->using(fn (array $data, CreateAction $action) => ActionErrors::run($action, fn () => app(EventService::class)->create($data))),
        ];
    }
}
