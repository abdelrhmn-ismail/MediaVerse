<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\Events\Tables;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Newsroom\Enums\EventKind;
use Modules\Newsroom\Enums\StoryStatus;
use Modules\Newsroom\Models\Event;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Services\EventService;
use Modules\Seo\Filament\ActionErrors;

class EventsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['previewStory.article', 'resultStory.article']))
            ->columns([
                TextColumn::make('starts_at')
                    ->label(__('newsroom.events_table.when'))
                    ->dateTime('D j M, H:i')
                    ->description(fn (Event $record): string => $record->starts_at->diffForHumans())
                    ->sortable(),
                TextColumn::make('title')
                    ->label(__('newsroom.events_table.event'))
                    ->description(fn (Event $record): ?string => $record->details !== null ? mb_strimwidth($record->details, 0, 120, '…') : null)
                    ->searchable()
                    ->wrap(),
                TextColumn::make('kind')->label(__('newsroom.events_table.kind'))->badge(),
                TextColumn::make('preview')
                    ->label(__('newsroom.events_table.preview'))
                    ->state(fn (Event $record): string => self::storyState($record->write_preview, $record->previewStory))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('newsroom.events_table.states.'.$state))
                    ->color(fn (string $state): string => self::color($state))
                    ->url(fn (Event $record): ?string => $record->previewStory?->article?->url() !== null && $record->previewStory->article->isLive() ? tenant()?->url($record->previewStory->article->url()) : null, shouldOpenInNewTab: true),
                TextColumn::make('result')
                    ->label(__('newsroom.events_table.result'))
                    ->state(fn (Event $record): string => self::storyState($record->write_result, $record->resultStory))
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __('newsroom.events_table.states.'.$state))
                    ->color(fn (string $state): string => self::color($state))
                    ->url(fn (Event $record): ?string => $record->resultStory?->article?->url() !== null && $record->resultStory->article->isLive() ? tenant()?->url($record->resultStory->article->url()) : null, shouldOpenInNewTab: true),
                TextColumn::make('source')
                    ->label(__('newsroom.events_table.source'))
                    ->formatStateUsing(fn (string $state): string => __('newsroom.events_table.sources.'.$state))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('starts_at')
            ->filters([
                Filter::make('coming')
                    ->label(__('newsroom.events_table.coming'))
                    ->default()
                    ->query(fn (Builder $query) => $query->where('starts_at', '>=', now()->subDay())),
                SelectFilter::make('kind')->label(__('newsroom.events_table.kind'))->options(EventKind::class),
            ])
            ->emptyStateHeading(__('newsroom.events_table.empty'))
            ->emptyStateDescription(__('newsroom.events_table.empty_help'))
            ->recordActions([
                Action::make('previewNow')
                    ->label(__('newsroom.events_table.preview_now'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->visible(fn (Event $record): bool => $record->preview_story_id === null && $record->starts_at->isFuture())
                    ->requiresConfirmation()
                    ->modalDescription(__('newsroom.events_table.preview_now_help'))
                    ->action(function (Event $record, Action $action): void {
                        ActionErrors::run($action, fn () => app(EventService::class)->previewNow($record));
                        Notification::make()->success()->title(__('newsroom.events_table.preview_planned'))->send();
                    }),
                TableActions::menu([
                    EditAction::make()
                        ->using(fn (Event $record, array $data, EditAction $action) => ActionErrors::run($action, fn () => app(EventService::class)->update($record, $data))),
                    DeleteAction::make()
                        ->using(fn (Event $record) => app(EventService::class)->delete($record)),
                ]),
            ]);
    }

    /** off, waiting (not planned yet), planned, written (a draft or waiting for review), live or failed. */
    protected static function storyState(bool $wanted, ?Story $story): string
    {
        if ($story === null) {
            return $wanted ? 'waiting' : 'off';
        }

        return match (true) {
            $story->article !== null && $story->article->isLive() => 'live',
            $story->article !== null => 'written',
            in_array($story->status, [StoryStatus::Planned, StoryStatus::Writing], true) => 'planned',
            default => 'failed',
        };
    }

    protected static function color(string $state): string
    {
        return match ($state) {
            'live' => 'success',
            'written', 'planned' => 'info',
            'failed' => 'danger',
            default => 'gray',
        };
    }
}
