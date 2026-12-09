<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\Redirects;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Seo\Filament\Resources\Redirects\Pages\ListRedirects;
use Modules\Seo\Filament\Resources\Redirects\Schemas\RedirectForm;
use Modules\Seo\Filament\Resources\Redirects\Tables\RedirectsTable;
use Modules\Seo\Models\Redirect;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedResource;

/**
 * Redirects of the selected site: added by hand, from the 404 monitor, or automatically
 * when an article or category URL changes. Created and edited in modals, through RedirectService.
 */
class RedirectResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'seo.redirect';

    protected static ?string $model = Redirect::class;

    protected static ?string $recordTitleAttribute = 'from_path';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUturnRight;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return RedirectForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RedirectsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRedirects::route('/'),
        ];
    }
}
