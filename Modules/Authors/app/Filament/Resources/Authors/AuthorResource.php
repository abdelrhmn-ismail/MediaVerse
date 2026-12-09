<?php

declare(strict_types=1);

namespace Modules\Authors\Filament\Resources\Authors;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Authors\Filament\Resources\Authors\Pages\CreateAuthor;
use Modules\Authors\Filament\Resources\Authors\Pages\EditAuthor;
use Modules\Authors\Filament\Resources\Authors\Pages\ListAuthors;
use Modules\Authors\Filament\Resources\Authors\Schemas\AuthorForm;
use Modules\Authors\Filament\Resources\Authors\Tables\AuthorsTable;
use Modules\Authors\Models\Author;
use Modules\Authors\Services\AuthorService;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedResource;

class AuthorResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'authors.author';

    protected static function editorsOnly(): bool
    {
        return true;
    }

    protected static ?string $model = Author::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 40;

    public static function canDelete(Model $record): bool
    {
        /** @var Author $record */
        return app(AuthorService::class)->canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        return AuthorForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AuthorsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuthors::route('/'),
            'create' => CreateAuthor::route('/create'),
            'edit' => EditAuthor::route('/{record}/edit'),
        ];
    }
}
