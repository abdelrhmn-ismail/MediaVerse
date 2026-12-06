<?php

declare(strict_types=1);

namespace Modules\Admins\Filament\Resources\AdminUsers\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Admins\Filament\Resources\AdminUsers\AdminUserResource;

class ListAdminUsers extends ListRecords
{
    protected static string $resource = AdminUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
