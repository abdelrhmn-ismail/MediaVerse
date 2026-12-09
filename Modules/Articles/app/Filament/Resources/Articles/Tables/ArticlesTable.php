<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Resources\Articles\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Services\ArticleService;
use Modules\Articles\Services\CorrectionService;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Core\Support\SiteMedia;

class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category.parent', 'author']))
            ->columns([
                ImageColumn::make('featured_image')->label('')->disk(SiteMedia::diskName())->getStateUsing(fn ($record) => $record->featured_image ?: $record->featured_image_url)->imageWidth(72)->imageHeight(48),

                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->lineClamp(2)
                    ->description(fn (Article $record) => $record->category?->fullName()),

                TextColumn::make('status')->badge()->sortable(),

                TextColumn::make('author.name')->label(__('articles.articles_table.author'))->toggleable(),

                TextColumn::make('published_at')
                    ->label(__('articles.articles_table.published'))
                    ->dateTime('M j, Y H:i')
                    ->sortable()
                    ->placeholder('—'),

                TextColumn::make('views_count')->label(__('articles.articles_table.views'))->numeric()->sortable()->toggleable(),

                IconColumn::make('is_featured')->label(__('articles.articles_table.featured'))->boolean()->toggleable(),
                IconColumn::make('is_breaking')->label(__('articles.articles_table.breaking'))->boolean()->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('updated_at')->label(__('articles.articles_table.updated'))->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->options(ArticleStatus::class)->multiple(),
                SelectFilter::make('category_id')->label(__('articles.articles_table.category'))->relationship('category', 'name')->searchable()->preload(),
                SelectFilter::make('author_id')->label(__('articles.articles_table.author'))->relationship('author', 'name')->searchable()->preload(),
                TernaryFilter::make('is_featured')->label(__('articles.articles_table.featured')),
                TernaryFilter::make('is_breaking')->label(__('articles.articles_table.breaking')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                TableActions::menu([
                    EditAction::make(),

                    Action::make('view')
                        ->label(__('articles.articles_table.view_site'))
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Article $record) => tenant()?->url($record->path()))
                        ->openUrlInNewTab()
                        ->visible(fn (Article $record) => $record->isLive() && ! $record->trashed()),

                    Action::make('correction')
                        ->label(__('articles.articles_table.add_correction'))
                        ->icon(Heroicon::OutlinedExclamationTriangle)
                        ->color('warning')
                        ->visible(fn (Article $record) => $record->isLive() && ! $record->trashed() && auth()->user()?->canPublish())
                        ->modalDescription(__('articles.articles_table.add_correction_help'))
                        ->schema([
                            Textarea::make('text')
                                ->label(__('articles.articles_table.correction'))
                                ->placeholder(__('articles.articles_table.correction_example'))
                                ->required()->rows(3)->maxLength(1000),
                        ])
                        ->action(function (Article $record, array $data, Action $action): void {
                            \Modules\Seo\Filament\ActionErrors::run($action, fn () => app(CorrectionService::class)->add($record, (string) $data['text'], auth()->id()));
                            Notification::make()->success()->title(__('articles.articles_table.correction_added'))->send();
                        }),

                    Action::make('submit')
                        ->label(__('articles.articles_table.submit_review'))
                        ->icon(Heroicon::OutlinedPaperAirplane)
                        ->color('primary')
                        ->requiresConfirmation()
                        ->visible(fn (Article $record) => ! $record->trashed() && $record->status === ArticleStatus::Draft && ! auth()->user()?->canPublish() && app(ArticleService::class)->canEdit($record, auth()->id()))
                        ->action(fn (Article $record) => app(ArticleService::class)->submitForReview($record, auth()->id())),

                    Action::make('publish')
                        ->label(fn (Article $record) => $record->status === ArticleStatus::Pending ? __('articles.articles_table.approve_publish') : __('actions.publish'))
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn (Article $record) => ! $record->trashed() && auth()->user()?->canPublish() && in_array($record->status, [ArticleStatus::Draft, ArticleStatus::Pending, ArticleStatus::Archived], true))
                        ->action(fn (Article $record) => app(ArticleService::class)->publish($record, auth()->id())),

                    Action::make('unpublish')
                        ->label(fn (Article $record) => $record->status === ArticleStatus::Pending ? __('articles.articles_table.back_to_draft') : __('articles.articles_table.to_drafts'))
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->requiresConfirmation()
                        ->visible(fn (Article $record) => ! $record->trashed() && auth()->user()?->canPublish() && in_array($record->status, [ArticleStatus::Published, ArticleStatus::Scheduled, ArticleStatus::Pending], true))
                        ->action(fn (Article $record) => app(ArticleService::class)->unpublish($record, auth()->id())),

                    DeleteAction::make()->label(__('articles.articles_table.move_trash'))->using(fn (Article $record) => app(ArticleService::class)->delete($record)),
                    RestoreAction::make()->using(fn (Article $record) => app(ArticleService::class)->restore($record)),
                    ForceDeleteAction::make()->using(fn (Article $record) => app(ArticleService::class)->forceDelete($record)),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')
                        ->visible(fn (): bool => (bool) auth()->user()?->canPublish())
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => self::eachArticle($records, fn (ArticleService $s, Article $a) => $s->publish($a, auth()->id()), 'published')),

                    BulkAction::make('archive')
                        ->visible(fn (): bool => (bool) auth()->user()?->canPublish())
                        ->icon(Heroicon::OutlinedArchiveBox)
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => self::eachArticle($records, fn (ArticleService $s, Article $a) => $s->archive($a, auth()->id()), 'archived')),

                    BulkAction::make('trash')
                        ->label(__('articles.articles_table.move_trash'))
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => self::eachArticle($records, fn (ArticleService $s, Article $a) => $s->delete($a), 'trashed')),
                ]),
            ]);
    }

    protected static function eachArticle(Collection $records, callable $callback, string $done): void
    {
        $service = app(ArticleService::class);

        $records->each(fn (Article $article) => $callback($service, $article));

        Notification::make()->success()->title(__('articles.articles_table.bulk_done.'.$done, ['count' => $records->count()]))->send();
    }
}
