<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Articles;

use BackedEnum;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Filament\Resources\Articles\Pages\CreateArticle;
use Modules\Articles\Filament\Resources\Articles\Pages\EditArticle;
use Modules\Articles\Filament\Resources\Articles\Pages\ListArticles;
use Modules\Articles\Filament\Resources\Articles\Schemas\ArticleForm;
use Modules\Articles\Filament\Resources\Articles\Tables\ArticlesTable;
use Modules\Articles\Models\Article;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use UnitEnum;

use function Filament\Support\original_request;
use Modules\Core\Filament\Concerns\TranslatedResource;

class ArticleResource extends Resource
{
    use RequiresSelectedSite;
    use TranslatedResource;

    protected static string $lang = 'articles.article';

    protected static ?string $model = Article::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 10;

    /**
     * Sidebar: "Add post", then "Posts" with one entry per status (the list's tabs), like a classic CMS.
     *
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        $route = static::getRouteBaseName();
        $onList = fn (): bool => original_request()->routeIs("{$route}.index");
        $tab = fn (): ?string => original_request()->query('tab');

        $items = [
            NavigationItem::make(__('nav.items.add_post'))
                ->key(static::class.'.create')
                ->group(static::getNavigationGroup())
                ->icon(Heroicon::OutlinedPlusCircle)
                ->sort(static::getNavigationSort() - 1)
                ->activeWhen(fn (): bool => original_request()->routeIs("{$route}.create"))
                ->url(fn (): string => static::getUrl('create', panel: 'site')),

            NavigationItem::make(__('nav.items.posts'))
                ->key(static::class)
                ->group(static::getNavigationGroup())
                ->icon(static::getNavigationIcon())
                ->sort(static::getNavigationSort())
                ->badge(static::getNavigationBadge())
                ->badgeTooltip(static::getNavigationBadgeTooltip())
                ->activeWhen(fn (): bool => original_request()->routeIs("{$route}.edit") || ($onList() && blank($tab())))
                ->url(fn (): string => static::getUrl('index', panel: 'site')),
        ];

        $statuses = ['published' => ArticleStatus::Published, 'scheduled' => ArticleStatus::Scheduled, 'pending' => ArticleStatus::Pending, 'drafts' => ArticleStatus::Draft, 'archived' => ArticleStatus::Archived];

        foreach (array_keys($statuses) as $i => $key) {
            $status = $statuses[$key];
            $items[] = NavigationItem::make(__('nav.items.'.$key))
                ->key(static::class.'.'.$status->value)
                ->group(static::getNavigationGroup())
                ->parentItem(__('nav.items.posts'))
                ->sort($i)
                ->activeWhen(fn (): bool => $onList() && $tab() === $status->value)
                ->url(fn (): string => static::getUrl('index', ['tab' => $status->value], panel: 'site'));
        }

        return $items;
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = Article::query()->where('status', ArticleStatus::Pending)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return __('articles.article.pending_review');
    }

    /** Writers open only their own drafts and articles waiting for review. */
    public static function canEdit(Model $record): bool
    {
        return parent::canEdit($record) && app(ArticleService::class)->canEdit($record, auth()->id());
    }

    public static function canDelete(Model $record): bool
    {
        return parent::canDelete($record) && app(ArticleService::class)->canEdit($record, auth()->id());
    }

    public static function canForceDelete(Model $record): bool
    {
        return parent::canForceDelete($record) && (bool) auth()->user()?->canPublish();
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
