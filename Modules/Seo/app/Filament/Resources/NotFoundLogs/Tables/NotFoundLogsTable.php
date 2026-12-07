<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\NotFoundLogs\Tables;

use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Seo\Filament\ActionErrors;
use Modules\Seo\Filament\Resources\Redirects\Schemas\RedirectForm;
use Modules\Seo\Models\NotFoundLog;
use Modules\Seo\Services\NotFoundService;

class NotFoundLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('path')->label('Missing URL')->searchable()->sortable()->copyable()->wrap(),
                TextColumn::make('hits')->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label('Last hit')->since()->sortable(),
                TextColumn::make('referrer')
                    ->label('Last referrer')
                    ->placeholder('Direct / unknown')
                    ->limit(50)
                    ->tooltip(fn (NotFoundLog $record) => $record->referrer)
                    ->toggleable(),
                TextColumn::make('created_at')->label('First seen')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('hits', 'desc')
            ->emptyStateHeading('No missing URLs')
            ->emptyStateDescription('Pages of this site that answer "not found" show up here, with how often they are requested.')
            ->recordActions([
                TableActions::menu([
                    Action::make('redirect')
                        ->label('Redirect…')
                        ->icon(Heroicon::OutlinedArrowUturnRight)
                        ->color('primary')
                        ->modalHeading(fn (NotFoundLog $record) => "Redirect {$record->path}")
                        ->modalSubmitActionLabel('Create redirect')
                        ->schema(RedirectForm::fields(withFrom: false))
                        ->action(function (NotFoundLog $record, array $data, Action $action): void {
                            ActionErrors::run($action, fn () => app(NotFoundService::class)->redirect($record, $data));

                            Notification::make()->success()->title('Redirect created')->send();
                        }),
                    Action::make('open')
                        ->label('Open')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->color('gray')
                        ->url(fn (NotFoundLog $record) => tenant()?->url($record->path))
                        ->openUrlInNewTab(),
                    DeleteAction::make()
                        ->label('Ignore')
                        ->modalHeading('Ignore this URL?')
                        ->modalDescription('It is removed from the list. It comes back if it is requested again.')
                        ->using(fn (NotFoundLog $record) => app(NotFoundService::class)->delete($record)),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label('Ignore selected')
                        ->using(fn (Collection $records) => $records->each(fn (NotFoundLog $record) => app(NotFoundService::class)->delete($record))),
                ]),
            ]);
    }
}
