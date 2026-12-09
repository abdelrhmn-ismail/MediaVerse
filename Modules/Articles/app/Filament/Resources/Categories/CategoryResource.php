<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Categories;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Articles\Filament\Resources\Categories\Pages\CreateCategory;
use Modules\Articles\Filament\Resources\Categories\Pages\EditCategory;
use Modules\Articles\Filament\Resources\Categories\Pages\ListCategories;
use Modules\Articles\Filament\Resources\Categories\Schemas\CategoryForm;
use Modules\Articles\Filament\Resources\Categories\Tables\CategoriesTable;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\CategoryService;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use UnitEnum;
use Modules\Core\Filament\Concerns\TranslatedResource;

class CategoryResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'articles.category';

    protected static function editorsOnly(): bool
    {
        return true;
    }

    protected static ?string $model = Category::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFolder;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 20;

    public static function canDelete(Model $record): bool
    {
        /** @var Category $record */
        return app(CategoryService::class)->canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        return CategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CategoriesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
