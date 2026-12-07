<?php

declare(strict_types=1);

namespace Modules\Pages\Filament\Resources\Pages\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Modules\Pages\Filament\Resources\Pages\PageResource;
use Modules\Pages\Services\PageService;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PageService::class)->create($data);
        } catch (ValidationException $e) {
            throw PageResource::formErrors($e);
        }
    }
}
