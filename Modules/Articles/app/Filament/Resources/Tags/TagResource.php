<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Tags;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Modules\Articles\Filament\Resources\Tags\Pages\CreateTag;
use Modules\Articles\Filament\Resources\Tags\Pages\EditTag;
use Modules\Articles\Filament\Resources\Tags\Pages\ListTags;
use Modules\Articles\Filament\Resources\Tags\Schemas\TagForm;
use Modules\Articles\Filament\Resources\Tags\Tables\TagsTable;
use Modules\Articles\Models\Tag;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedResource;

class TagResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'articles.tag';

    protected static ?string $model = Tag::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return TagForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return TagsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTags::route('/'),
            'create' => CreateTag::route('/create'),
            'edit' => EditTag::route('/{record}/edit'),
        ];
    }
}
