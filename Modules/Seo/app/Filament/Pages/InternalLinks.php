<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Articles\Models\Article;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Seo\Repositories\Eloquent\ArticleLinkRepository;
use Modules\Seo\Services\InternalLinkService;
use UnitEnum;

/**
 * Live articles of the selected site that no other live article links to ("orphans"). Search
 * engines find and rank them poorly; "Link to it" adds a "Read also" line in related articles.
 */
class InternalLinks extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'seo.internal_links';

    protected static ?string $slug = 'internal-links';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 14;

    public function getSubheading(): ?string
    {
        $summary = app(InternalLinkService::class)->summary();

        return __('seo.internal_links.summary', ['linked' => $summary['linked'], 'orphans' => $summary['orphans']]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reindex')
                ->label(__('seo.internal_links.reindex'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (): void {
                    $count = app(InternalLinkService::class)->reindexAll();
                    Notification::make()->success()->title(__('seo.internal_links.reindexed', ['count' => $count]))->send();
                }),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            // Listing query (allowed for Filament tables): live articles nothing links to.
            ->query(fn (): Builder => ArticleLinkRepository::orphans(Article::query()->live()->with('category.parent')))
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('seo.internal_links.article'))
                    ->searchable()
                    ->wrap()
                    ->description(fn (Article $record) => $record->category?->fullName()),
                TextColumn::make('published_at')->label(__('seo.internal_links.published'))->since()->sortable(),
                TextColumn::make('views_count')->label(__('seo.internal_links.views'))->numeric()->sortable(),
            ])
            ->recordActions([
                Action::make('linkTo')
                    ->label(__('seo.internal_links.link_to_it'))
                    ->icon(Heroicon::OutlinedLink)
                    ->action(function (Article $record): void {
                        $added = app(InternalLinkService::class)->linkBack($record, InternalLinkService::BACKLINKS, false);

                        $added > 0
                            ? Notification::make()->success()->title(trans_choice('seo.internal_links.linked', $added, ['count' => $added]))->send()
                            : Notification::make()->warning()->title(__('seo.internal_links.nothing_related'))->body(__('seo.internal_links.nothing_related_help'))->send();
                    }),
                TableActions::menu([
                    Action::make('edit')
                        ->label(__('seo.internal_links.edit'))
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->url(fn (Article $record) => ArticleResource::getUrl('edit', ['record' => $record])),
                ]),
            ])
            ->emptyStateHeading(__('seo.internal_links.no_orphans'))
            ->emptyStateDescription(__('seo.internal_links.no_orphans_help'));
    }
}
