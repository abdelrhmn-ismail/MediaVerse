<?php

declare(strict_types=1);

namespace Modules\Comments\Filament\Resources\Comments\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\Comments\Models\Comment;
use Modules\Comments\Services\CommentService;
use Modules\Core\Filament\Tables\TableActions;

class CommentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['article.category', 'parent']))
            ->columns([
                TextColumn::make('author_name')
                    ->label('Author')
                    ->description(fn (Comment $record): ?string => $record->author_email)
                    ->searchable(['author_name', 'author_email']),
                TextColumn::make('body')
                    ->label('Comment')
                    ->description(fn (Comment $record): ?string => $record->isReply() ? 'Reply to '.($record->parent?->author_name ?? 'a comment') : null, position: 'above')
                    ->limit(160)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('article.title')
                    ->label('Post')
                    ->limit(50)
                    ->placeholder('—')
                    ->url(fn (Comment $record): ?string => self::articleUrl($record))
                    ->openUrlInNewTab(),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Sent')->since()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading('No comments here')
            ->emptyStateDescription('Readers comment with the form under each post. Comments are on or off in Settings → General → Comments.')
            ->recordActions([
                TableActions::menu([
                    Action::make('viewOnSite')
                        ->label('View on site')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->color('gray')
                        ->url(fn (Comment $record): ?string => ($url = self::articleUrl($record)) ? $url.'#comment-'.$record->id : null)
                        ->openUrlInNewTab()
                        ->visible(fn (Comment $record): bool => $record->isApproved() && self::articleUrl($record) !== null),

                    Action::make('approve')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->visible(fn (Comment $record): bool => ! $record->isApproved())
                        ->action(fn (Comment $record) => app(CommentService::class)->approve($record)),

                    Action::make('unapprove')
                        ->label('Unapprove')
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('warning')
                        ->visible(fn (Comment $record): bool => $record->isApproved())
                        ->action(fn (Comment $record) => app(CommentService::class)->unapprove($record)),

                    Action::make('spam')
                        ->label('Mark as spam')
                        ->icon(Heroicon::OutlinedShieldExclamation)
                        ->color('danger')
                        ->visible(fn (Comment $record): bool => ! $record->isSpam())
                        ->action(fn (Comment $record) => app(CommentService::class)->markAsSpam($record)),

                    Action::make('reply')
                        ->icon(Heroicon::OutlinedChatBubbleLeft)
                        ->color('gray')
                        ->modalDescription(fn (Comment $record): string => 'Published at once under '.$record->author_name.'\'s comment, with your name.')
                        ->schema([
                            Textarea::make('body')->label('Reply')->required()->rows(5)->maxLength((int) config('comments.max_length', 5000)),
                        ])
                        ->visible(fn (Comment $record): bool => ! $record->isSpam())
                        ->action(function (Comment $record, array $data): void {
                            $user = auth()->user();
                            app(CommentService::class)->reply($record, $data['body'], (string) ($user->name ?? 'Editor'), $user?->email);
                            Notification::make()->success()->title('Reply published')->send();
                        }),

                    EditAction::make()->using(fn (Comment $record, array $data): Comment => app(CommentService::class)->update($record, $data)),

                    DeleteAction::make()
                        ->modalDescription('The comment and its replies are deleted.')
                        ->using(fn (Comment $record) => app(CommentService::class)->delete($record)),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approve')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->action(fn (Collection $records) => self::each($records, fn (CommentService $s, Comment $c) => $s->approve($c), 'approved')),

                    BulkAction::make('spam')
                        ->label('Mark as spam')
                        ->icon(Heroicon::OutlinedShieldExclamation)
                        ->action(fn (Collection $records) => self::each($records, fn (CommentService $s, Comment $c) => $s->markAsSpam($c), 'marked as spam')),

                    BulkAction::make('delete')
                        ->icon(Heroicon::OutlinedTrash)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => self::each($records, fn (CommentService $s, Comment $c) => $s->delete($c), 'deleted')),
                ]),
            ]);
    }

    /** Public URL of the comment's post, or null when the post is not live. */
    protected static function articleUrl(Comment $record): ?string
    {
        $article = $record->article;

        return $article !== null && $article->isLive() ? tenant()?->url($article->path()) : null;
    }

    protected static function each(Collection $records, callable $callback, string $done): void
    {
        $service = app(CommentService::class);

        $records->each(fn (Comment $comment) => $callback($service, $comment));

        Notification::make()->success()->title($records->count().' comments '.$done)->send();
    }
}
