<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Categories\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Articles\Filament\Resources\Categories\CategoryResource;
use Modules\Articles\Services\CategoryService;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(CategoryService::class)->create($data);
    }
}
