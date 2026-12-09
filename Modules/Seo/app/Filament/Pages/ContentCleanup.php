<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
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
use Modules\Seo\Filament\ActionErrors;
use Modules\Seo\Services\ContentCleanupService;
use UnitEnum;

/**
 * Weak content of the selected site: articles competing for the same Google search (merge one into
 * the other) and old articles nobody reads (retire them to their category). ContentCleanupService.
 */
class ContentCleanup extends Page implements HasTable
{
    use InteractsWithTable;
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'seo.content_cleanup';

    protected static ?string $slug = 'content-cleanup';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBoxXMark;

    protected static string|UnitEnum|null $navigationGroup = 'SEO tools';

    protected static ?int $navigationSort = 16;

    protected string $view = 'seo::filament.content-cleanup';

    protected static function editorsOnly(): bool
    {
        return true;
    }

    protected function getViewData(): array
    {
        return ['competing' => app(ContentCleanupService::class)->competing()];
    }

    /** Merge: archive "from" and send its URL to "into". Used from the view with arguments. */
    public function mergeAction(): Action
    {
        return Action::make('merge')
            ->label(__('seo.content_cleanup.merge'))
            ->icon(Heroicon::OutlinedArrowsPointingIn)
            ->size('sm')
            ->requiresConfirmation()
            ->modalDescription(fn (array $arguments): string => __('seo.content_cleanup.merge_help', [
                'from' => Article::query()->find($arguments['from'] ?? 0)?->title ?? '',
                'into' => Article::query()->find($arguments['into'] ?? 0)?->title ?? '',
            ]))
            ->action(function (array $arguments, Action $action): void {
                $from = Article::query()->findOrFail($arguments['from'] ?? 0);
                $into = Article::query()->findOrFail($arguments['into'] ?? 0);
                ActionErrors::run($action, fn () => app(ContentCleanupService::class)->merge($from, $into, auth()->id()));
                Notification::make()->success()->title(__('seo.content_cleanup.merged'))->send();
            });
    }

    public function table(Table $table): Table
    {
        return $table
            // Listing query (allowed for Filament tables): the articles the service found.
            ->query(fn (): Builder => Article::query()->whereKey(app(ContentCleanupService::class)->stale()->pluck('id')->all()))
            ->defaultSort('published_at')
            ->heading(__('seo.content_cleanup.stale', ['days' => ContentCleanupService::QUIET_DAYS]))
            ->description(__('seo.content_cleanup.stale_help', ['age' => ContentCleanupService::STALE_DAYS, 'days' => ContentCleanupService::QUIET_DAYS]))
            ->columns([
                TextColumn::make('title')->label(__('seo.content_cleanup.article'))->wrap(),
                TextColumn::make('published_at')->label(__('seo.content_cleanup.published'))->date(),
            ])
            ->recordActions([
                Action::make('retire')
                    ->label(__('seo.content_cleanup.retire'))
                    ->icon(Heroicon::OutlinedArchiveBox)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription(__('seo.content_cleanup.retire_help'))
                    ->action(function (Article $record): void {
                        app(ContentCleanupService::class)->retire($record, auth()->id());
                        Notification::make()->success()->title(__('seo.content_cleanup.retired'))->send();
                    }),
                Action::make('edit')
                    ->label(__('seo.content_cleanup.update'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->url(fn (Article $record): string => ArticleResource::getUrl('edit', ['record' => $record])),
            ])
            ->emptyStateHeading(__('seo.content_cleanup.no_stale'));
    }
}
