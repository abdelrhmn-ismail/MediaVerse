<?php

declare(strict_types=1);

namespace Modules\Distribution\Filament\Resources\DistributionPosts\Tables;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Distribution\Enums\Channel;
use Modules\Distribution\Enums\PostStatus;
use Modules\Distribution\Models\DistributionPost;
use Modules\Distribution\Services\DistributionService;

class DistributionPostsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('article'))
            ->columns([
                TextColumn::make('article.title')
                    ->label(__('distribution.posts_table.article'))
                    ->limit(60)
                    ->searchable()
                    ->url(fn (DistributionPost $record): ?string => $record->article && ! $record->article->trashed() ? ArticleResource::getUrl('edit', ['record' => $record->article_id]) : null),
                TextColumn::make('channel')->label(__('distribution.posts_table.channel'))->badge(),
                TextColumn::make('status')->label(__('distribution.posts_table.status'))->badge(),
                TextColumn::make('recipients')
                    ->label(__('distribution.posts_table.recipients'))
                    ->numeric()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('error')
                    ->label(__('distribution.posts_table.error'))
                    ->limit(70)
                    ->tooltip(fn (DistributionPost $record): ?string => $record->error)
                    ->color('danger')
                    ->placeholder('—')
                    ->wrap(),
                TextColumn::make('attempts')->label(__('distribution.posts_table.attempts'))->numeric()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('posted_at')->label(__('distribution.posts_table.posted'))->since()->placeholder('—')->sortable(),
                TextColumn::make('created_at')->label(__('distribution.posts_table.queued'))->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('channel')->label(__('distribution.posts_table.channel'))->options(Channel::class),
                SelectFilter::make('status')->label(__('distribution.posts_table.status'))->options(PostStatus::class),
            ])
            ->emptyStateHeading(__('distribution.posts_table.empty'))
            ->emptyStateDescription(__('distribution.posts_table.empty_help'))
            ->recordActions([
                TableActions::menu([
                    Action::make('open')
                        ->label(__('distribution.posts_table.open'))
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->color('gray')
                        ->url(fn (DistributionPost $record): ?string => $record->external_url)
                        ->openUrlInNewTab()
                        ->visible(fn (DistributionPost $record): bool => filled($record->external_url)),
                    Action::make('postAgain')
                        ->label(__('distribution.posts_table.post_again'))
                        ->icon(Heroicon::OutlinedArrowPath)
                        ->requiresConfirmation()
                        ->modalDescription(fn (DistributionPost $record): string => $record->status === PostStatus::Sent
                            ? __('distribution.posts_table.post_again_sent')
                            : __('distribution.posts_table.post_again_help'))
                        ->visible(fn (DistributionPost $record): bool => $record->status !== PostStatus::Sending)
                        ->action(function (DistributionPost $record): void {
                            app(DistributionService::class)->retry($record);
                            Notification::make()->success()->title(__('distribution.posts_table.queued_again'))->send();
                        }),
                ]),
            ]);
    }
}
