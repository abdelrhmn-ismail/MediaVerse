<?php

declare(strict_types=1);

namespace Modules\Admins\Filament\Resources\AdminUsers\Pages;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Admins\Filament\Resources\AdminUsers\AdminUserResource;
use Modules\Admins\Services\AdminUserService;

class EditAdminUser extends EditRecord
{
    protected static string $resource = AdminUserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(fn (User $record) => app(AdminUserService::class)->delete($record, auth()->user())),
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        return app(AdminUserService::class)->update($record, $data);
    }
}
