<?php

declare(strict_types=1);

namespace Modules\Activity\Filament\Resources\ActivityLogs;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Activity\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use Modules\Activity\Filament\Resources\ActivityLogs\Tables\ActivityLogsTable;
use Modules\Activity\Models\ActivityLog;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use UnitEnum;

/**
 * Read-only log of admin changes on the selected site.
 */
class ActivityLogResource extends Resource
{
    use RequiresSelectedSite;

    protected static function editorsOnly(): bool
    {
        return true;
    }

    protected static ?string $model = ActivityLog::class;

    protected static ?string $modelLabel = 'activity';

    protected static ?string $pluralModelLabel = 'Activity log';

    protected static ?string $navigationLabel = 'Activity log';

    protected static ?string $slug = 'activity-log';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 95;

    public static function table(Table $table): Table
    {
        return ActivityLogsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListActivityLogs::route('/'),
        ];
    }
}
