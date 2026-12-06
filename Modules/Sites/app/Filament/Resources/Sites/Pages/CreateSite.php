<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Resources\Sites\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Sites\Filament\Resources\Sites\SiteResource;
use Modules\Sites\Services\SiteService;

class CreateSite extends CreateRecord
{
    protected static string $resource = SiteResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(SiteService::class)->create($data);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Site created with its own database';
    }
}
