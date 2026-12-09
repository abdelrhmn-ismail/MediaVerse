<?php

declare(strict_types=1);

namespace Modules\Admins\Filament\Resources\AdminUsers;

use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Admins\Filament\Resources\AdminUsers\Pages\CreateAdminUser;
use Modules\Admins\Filament\Resources\AdminUsers\Pages\EditAdminUser;
use Modules\Admins\Filament\Resources\AdminUsers\Pages\ListAdminUsers;
use Modules\Admins\Filament\Resources\AdminUsers\Schemas\AdminUserForm;
use Modules\Admins\Filament\Resources\AdminUsers\Tables\AdminUsersTable;
use Modules\Admins\Services\AdminUserService;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedResource;

/**
 * Admin users. Only Super Admins can see or manage them.
 */
class AdminUserResource extends Resource
{
    use TranslatedResource;

    protected static string $lang = 'admins.admin_user';

    protected static ?string $model = User::class;

    protected static ?string $slug = 'admin-users';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Platform';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete(Model $record): bool
    {
        /** @var User $record */
        return static::canViewAny() && app(AdminUserService::class)->canDelete($record, auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return AdminUserForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AdminUsersTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdminUsers::route('/'),
            'create' => CreateAdminUser::route('/create'),
            'edit' => EditAdminUser::route('/{record}/edit'),
        ];
    }
}
