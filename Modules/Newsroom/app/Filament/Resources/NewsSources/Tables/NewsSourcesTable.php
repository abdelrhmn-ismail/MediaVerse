<?php

declare(strict_types=1);

namespace Modules\Newsroom\Filament\Resources\NewsSources\Tables;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Newsroom\Models\Source;
use Modules\Newsroom\Services\SourceService;
use Modules\Seo\Filament\ActionErrors;

class NewsSourcesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('newsroom.news_sources_table.name'))
                    ->description(fn (Source $record): string => mb_strimwidth($record->url, 0, 80, '…'))
                    ->searchable(['name', 'url'])
                    ->sortable(),
                IconColumn::make('is_active')->label(__('newsroom.news_sources_table.active'))->boolean(),
                TextColumn::make('last_fetched_at')
                    ->label(__('newsroom.news_sources_table.last_read'))
                    ->since()
                    ->placeholder(__('newsroom.news_sources_table.never'))
                    ->sortable(),
                TextColumn::make('last_error')
                    ->label(__('newsroom.news_sources_table.result'))
                    ->state(fn (Source $record): string => $record->last_error ?? __('newsroom.news_sources_table.ok'))
                    ->color(fn (Source $record): string => $record->last_error === null ? 'success' : 'danger')
                    ->wrap(),
            ])
            ->defaultSort('name')
            ->emptyStateHeading(__('newsroom.news_sources_table.empty'))
            ->emptyStateDescription(__('newsroom.news_sources_table.empty_help'))
            ->recordActions([
                Action::make('check')
                    ->label(__('newsroom.news_sources_table.check'))
                    ->icon(Heroicon::OutlinedSignal)
                    ->color('gray')
                    ->action(function (Source $record, Action $action): void {
                        $count = ActionErrors::run($action, fn () => app(SourceService::class)->check($record));
                        Notification::make()->success()->title(trans_choice('newsroom.news_sources_table.checked', $count, ['count' => $count]))->send();
                    }),
                TableActions::menu([
                    Action::make('toggle')
                        ->label(fn (Source $record): string => __($record->is_active ? 'newsroom.news_sources_table.turn_off' : 'newsroom.news_sources_table.turn_on'))
                        ->icon(fn (Source $record) => $record->is_active ? Heroicon::OutlinedPause : Heroicon::OutlinedPlay)
                        ->action(fn (Source $record) => app(SourceService::class)->setActive($record, ! $record->is_active)),
                    EditAction::make()
                        ->using(fn (Source $record, array $data, EditAction $action) => ActionErrors::run($action, fn () => app(SourceService::class)->update($record, $data))),
                    DeleteAction::make()
                        ->using(fn (Source $record) => app(SourceService::class)->delete($record)),
                ]),
            ]);
    }
}
