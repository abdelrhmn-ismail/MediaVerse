<?php

declare(strict_types=1);

namespace Modules\Activity\Filament\Resources\ActivityLogs\Tables;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Modules\Activity\Enums\ActivityAction;
use Modules\Activity\Models\ActivityLog;
use Modules\Activity\Services\ActivityService;
use Modules\Core\Filament\Tables\TableActions;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')->label(__('activity.activity_logs_table.when'))->since()->dateTimeTooltip()->sortable(),
                TextColumn::make('admin_name')->label(__('activity.activity_logs_table.admin'))->placeholder('—')->searchable(),
                TextColumn::make('action')->badge(),
                TextColumn::make('subject_label')
                    ->label(__('activity.activity_logs_table.item'))
                    ->description(fn (ActivityLog $record) => $record->subjectName())
                    ->limit(60)
                    ->searchable(),
                TextColumn::make('changes')
                    ->label(__('activity.activity_logs_table.changes'))
                    ->state(fn (ActivityLog $record) => self::summary($record))
                    ->placeholder('—')
                    ->limit(70)
                    ->color('gray'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('action')->options(ActivityAction::class),
                SelectFilter::make('subject_type')->label(__('activity.activity_logs_table.item_type'))->options(fn () => app(ActivityService::class)->subjectTypeOptions()),
                SelectFilter::make('admin_name')->label(__('activity.activity_logs_table.admin'))->options(fn () => app(ActivityService::class)->adminOptions()),
            ])
            ->recordActions([
                TableActions::menu([
                    Action::make('view')
                        ->icon(Heroicon::OutlinedEye)
                        ->color('gray')
                        ->modalHeading(fn (ActivityLog $record) => $record->action->getLabel().': '.$record->subject_label)
                        ->modalContent(fn (ActivityLog $record) => view('activity::filament.changes', ['record' => $record]))
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel(__('activity.activity_logs_table.close')),
                ]),
            ])
            ->poll('60s');
    }

    /** "status, title, category_id" */
    protected static function summary(ActivityLog $record): ?string
    {
        if (empty($record->changes)) {
            return null;
        }

        return collect(array_keys($record->changes))->map(fn (string $key) => Str::headline($key))->implode(', ');
    }
}
