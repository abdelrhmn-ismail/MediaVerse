<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\NewsSources\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Newsroom\Filament\Resources\NewsSources\NewsSourceResource;
use Modules\Newsroom\Services\SourceService;
use Modules\Seo\Filament\ActionErrors;

class ListNewsSources extends ListRecords
{
    protected static string $resource = NewsSourceResource::class;

    public function getSubheading(): ?string
    {
        return __('newsroom.list_news_sources.help');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('newsroom.list_news_sources.add'))
                ->using(fn (array $data, CreateAction $action) => ActionErrors::run($action, fn () => app(SourceService::class)->create($data))),
        ];
    }
}
