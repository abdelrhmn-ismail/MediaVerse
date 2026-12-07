<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\NotFoundLogs;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Seo\Filament\Resources\NotFoundLogs\Pages\ListNotFoundLogs;
use Modules\Seo\Filament\Resources\NotFoundLogs\Tables\NotFoundLogsTable;
use Modules\Seo\Models\NotFoundLog;
use UnitEnum;

/**
 * The 404 monitor of the selected site: missing URLs visitors and crawlers asked for,
 * most requested first, each one a click away from a redirect.
 */
class NotFoundLogResource extends Resource
{
    use RequiresSelectedSite;

    protected static ?string $model = NotFoundLog::class;

    protected static ?string $slug = 'not-found-monitor';

    protected static ?string $recordTitleAttribute = 'path';

    protected static ?string $navigationLabel = '404 monitor';

    protected static ?string $modelLabel = 'missing URL';

    protected static ?string $pluralModelLabel = '404 monitor';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedExclamationTriangle;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 40;

    public static function table(Table $table): Table
    {
        return NotFoundLogsTable::configure($table);
    }

    public static function canCreate(): bool
    {
        return false; // rows are recorded by the site itself
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNotFoundLogs::route('/'),
        ];
    }
}
