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
                TextColumn::make('path')->label(__('seo.not_found_logs_table.missing_url'))->searchable()->sortable()->copyable()->wrap(),
                TextColumn::make('hits')->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label(__('seo.not_found_logs_table.last_hit'))->since()->sortable(),
                TextColumn::make('referrer')
                    ->label(__('seo.not_found_logs_table.last_referrer'))
                    ->placeholder(__('seo.not_found_logs_table.direct_unknown'))
                    ->limit(50)
                    ->tooltip(fn (NotFoundLog $record) => $record->referrer)
                    ->toggleable(),
                TextColumn::make('created_at')->label(__('seo.not_found_logs_table.first_seen'))->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('hits', 'desc')
            ->emptyStateHeading(__('seo.not_found_logs_table.no_missing_urls'))
            ->emptyStateDescription(__('seo.not_found_logs_table.pages_site_answer_not_found_show'))
            ->recordActions([
                TableActions::menu([
                    Action::make('redirect')
                        ->label(__('seo.not_found_logs_table.redirect'))
                        ->icon(Heroicon::OutlinedArrowUturnRight)
                        ->color('primary')
                        ->modalHeading(fn (NotFoundLog $record) => __('seo.not_found_logs_table.redirect_path', ['path' => $record->path]))
                        ->modalSubmitActionLabel(__('seo.not_found_logs_table.create_redirect'))
                        ->schema(RedirectForm::fields(withFrom: false))
                        ->action(function (NotFoundLog $record, array $data, Action $action): void {
                            ActionErrors::run($action, fn () => app(NotFoundService::class)->redirect($record, $data));

                            Notification::make()->success()->title(__('seo.not_found_logs_table.redirect_created'))->send();
                        }),
                    Action::make('open')
                        ->label(__('seo.not_found_logs_table.open'))
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->color('gray')
                        ->url(fn (NotFoundLog $record) => tenant()?->url($record->path))
                        ->openUrlInNewTab(),
                    DeleteAction::make()
                        ->label(__('seo.not_found_logs_table.ignore'))
                        ->modalHeading(__('seo.not_found_logs_table.ignore_url'))
                        ->modalDescription(__('seo.not_found_logs_table.removed_list_comes_back_if_requested'))
                        ->using(fn (NotFoundLog $record) => app(NotFoundService::class)->delete($record)),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('seo.not_found_logs_table.ignore_selected'))
                        ->using(fn (Collection $records) => $records->each(fn (NotFoundLog $record) => app(NotFoundService::class)->delete($record))),
                ]),
            ]);
    }
}
