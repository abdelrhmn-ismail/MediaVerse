<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Articles\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Articles\Services\ArticleService;

class CreateArticle extends CreateRecord
{
    protected static string $resource = ArticleResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(ArticleService::class)->create($data, auth()->id());
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
