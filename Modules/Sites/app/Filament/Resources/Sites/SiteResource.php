<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Resources\Sites;

use App\Models\Tenant;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Sites\Filament\Resources\Sites\Pages\CreateSite;
use Modules\Sites\Filament\Resources\Sites\Pages\EditSite;
use Modules\Sites\Filament\Resources\Sites\Pages\ListSites;
use Modules\Sites\Filament\Resources\Sites\Schemas\SiteForm;
use Modules\Sites\Filament\Resources\Sites\Tables\SitesTable;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedResource;

class SiteResource extends Resource
{
    use TranslatedResource;

    protected static string $lang = 'sites.site';

    protected static ?string $model = Tenant::class;

    protected static ?string $slug = 'sites';

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = -1;

    /** Writers work inside a site's dashboard only. */
    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->canPublish() && parent::canAccess();
    }

    public static function form(Schema $schema): Schema
    {
        return SiteForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SitesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSites::route('/'),
            'create' => CreateSite::route('/create'),
            'edit' => EditSite::route('/{record}/edit'),
        ];
    }
}
