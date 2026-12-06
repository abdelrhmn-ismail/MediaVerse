<?php

declare(strict_types=1);

namespace Modules\Authors\Filament\Resources\Authors\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Authors\Filament\Resources\Authors\AuthorResource;
use Modules\Authors\Services\AuthorService;

class CreateAuthor extends CreateRecord
{
    protected static string $resource = AuthorResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(AuthorService::class)->create($data);
    }
}
