<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Articles;

use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Resources\Articles\Pages\CreateArticle;
use Modules\Articles\Filament\Resources\Articles\Pages\EditArticle;
use Modules\Articles\Filament\Resources\Articles\Pages\ListArticles;
use Modules\Articles\Filament\Resources\Articles\Schemas\ArticleForm;
use Modules\Articles\Filament\Resources\Articles\Tables\ArticlesTable;
use Modules\Articles\Models\Article;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use UnitEnum;

class ArticleResource extends Resource
{
    use RequiresSelectedSite;

    protected static ?string $model = Article::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 10;

    public static function getNavigationBadge(): ?string
    {
        $drafts = Article::query()->where('status', ArticleStatus::Draft)->count();

        return $drafts > 0 ? (string) $drafts : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Drafts';
    }

    public static function form(Schema $schema): Schema
    {
        return ArticleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ArticlesTable::configure($table);
    }

    /**
     * Include trashed articles so the Trash filter and restore actions work.
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'slug'];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticles::route('/'),
            'create' => CreateArticle::route('/create'),
            'edit' => EditArticle::route('/{record}/edit'),
        ];
    }
}
