<?php

declare(strict_types=1);

namespace Modules\Pages\Filament\Resources\Pages;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Validation\ValidationException;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Pages\Filament\Resources\Pages\Pages\CreatePage;
use Modules\Pages\Filament\Resources\Pages\Pages\EditPage;
use Modules\Pages\Filament\Resources\Pages\Pages\ListPages;
use Modules\Pages\Filament\Resources\Pages\Schemas\PageForm;
use Modules\Pages\Filament\Resources\Pages\Tables\PagesTable;
use Modules\Pages\Models\Page;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedResource;

/**
 * Static pages of the site (About, Contact, Privacy, ...), shown at "/{slug}".
 * Sits in the top part of the site sidebar: Home, Navigation, Pages.
 */
class PageResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'pages.page';

    protected static ?string $model = Page::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocument;

    protected static string|UnitEnum|null $navigationGroup = null;

    /** Home is -2, Navigation -1. */
    protected static ?int $navigationSort = 0;

    public static function form(Schema $schema): Schema
    {
        return PageForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PagesTable::configure($table);
    }

    /** Service errors ("slug") as form errors ("data.slug"), so they show under the field. */
    public static function formErrors(ValidationException $e): ValidationException
    {
        return ValidationException::withMessages(
            collect($e->errors())->mapWithKeys(fn (array $messages, string $key): array => ["data.{$key}" => $messages])->all(),
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
