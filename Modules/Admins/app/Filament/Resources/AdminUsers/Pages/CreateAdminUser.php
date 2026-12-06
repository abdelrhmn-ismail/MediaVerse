<?php

declare(strict_types=1);

namespace Modules\Admins\Filament\Resources\AdminUsers\Pages;

use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Admins\Filament\Resources\AdminUsers\AdminUserResource;
use Modules\Admins\Services\AdminUserService;

class CreateAdminUser extends CreateRecord
{
    protected static string $resource = AdminUserResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(AdminUserService::class)->create($data);
    }
}
