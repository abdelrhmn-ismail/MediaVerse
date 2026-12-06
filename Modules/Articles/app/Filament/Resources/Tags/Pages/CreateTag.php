<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Tags\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Articles\Filament\Resources\Tags\TagResource;
use Modules\Articles\Services\TagService;

class CreateTag extends CreateRecord
{
    protected static string $resource = TagResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(TagService::class)->create($data);
    }
}
