<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\Topics\Pages;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Modules\Seo\Filament\ActionErrors;
use Modules\Seo\Filament\Resources\Topics\TopicResource;
use Modules\Seo\Services\TopicService;

class ListTopics extends ListRecords
{
    protected static string $resource = TopicResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('suggest')
                ->label(__('seo.list_topics.suggest'))
                ->icon(Heroicon::OutlinedLightBulb)
                ->color('gray')
                ->tooltip(__('seo.list_topics.suggest_help', ['count' => TopicService::MIN_ARTICLES]))
                ->action(function (): void {
                    $added = app(TopicService::class)->suggest();
                    Notification::make()->success()->title(trans_choice('seo.list_topics.suggested', $added, ['count' => $added]))->send();
                }),
            CreateAction::make()
                ->label(__('seo.list_topics.add'))
                ->using(fn (array $data, CreateAction $action) => ActionErrors::run($action, fn () => app(TopicService::class)->create($data))),
        ];
    }
}
