<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\Topics\Tables;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Seo\Filament\ActionErrors;
use Modules\Seo\Models\Topic;
use Modules\Seo\Services\TopicService;

class TopicsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('seo.topics_table.topic'))
                    ->description(fn (Topic $record): string => $record->url())
                    ->searchable()
                    ->sortable(),
                TextColumn::make('articles')
                    ->label(__('seo.topics_table.articles'))
                    ->state(fn (Topic $record): int => app(TopicService::class)->articleCount($record))
                    ->badge()
                    ->color(fn (int $state): string => $state >= TopicService::MIN_ARTICLES ? 'success' : 'warning')
                    ->tooltip(__('seo.topics_table.articles_help', ['count' => TopicService::MIN_ARTICLES])),
                TextColumn::make('intro')
                    ->label(__('seo.topics_table.intro'))
                    ->state(fn (Topic $record): string => $record->intro ? __('seo.topics_table.written') : __('seo.topics_table.missing'))
                    ->badge()
                    ->color(fn (Topic $record): string => $record->intro ? 'success' : 'gray'),
                TextColumn::make('market_symbol')->label(__('seo.topics_table.price'))->placeholder('—'),
                IconColumn::make('is_active')->label(__('seo.topics_table.on_site'))->boolean(),
            ])
            ->defaultSort('name')
            ->emptyStateHeading(__('seo.topics_table.empty'))
            ->emptyStateDescription(__('seo.topics_table.empty_help', ['count' => TopicService::MIN_ARTICLES]))
            ->recordActions([
                Action::make('open')
                    ->label(__('seo.topics_table.open'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->visible(fn (Topic $record): bool => $record->is_active)
                    ->url(fn (Topic $record): ?string => tenant()?->url($record->url()))
                    ->openUrlInNewTab(),
                TableActions::menu([
                    Action::make('writeIntro')
                        ->label(__('seo.topics_table.write_intro'))
                        ->icon(Heroicon::OutlinedSparkles)
                        ->requiresConfirmation()
                        ->modalDescription(__('seo.topics_table.write_intro_help'))
                        ->action(function (Topic $record, Action $action): void {
                            ActionErrors::run($action, fn () => app(TopicService::class)->writeIntro($record));
                            Notification::make()->success()->title(__('seo.topics_table.intro_written'))->send();
                        }),
                    EditAction::make()
                        ->using(fn (Topic $record, array $data, EditAction $action) => ActionErrors::run($action, fn () => app(TopicService::class)->update($record, $data))),
                    DeleteAction::make()
                        ->using(fn (Topic $record) => app(TopicService::class)->delete($record)),
                ]),
            ]);
    }
}
