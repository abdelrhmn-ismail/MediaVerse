<?php

declare(strict_types=1);

namespace Modules\Seo\Filament\Resources\Redirects\Tables;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Seo\Enums\RedirectType;
use Modules\Seo\Filament\ActionErrors;
use Modules\Seo\Models\Redirect;
use Modules\Seo\Services\RedirectService;

class RedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from_path')->label(__('seo.redirects_table.old_path'))->searchable()->sortable()->copyable()->wrap(),
                TextColumn::make('to_path')
                    ->label(__('seo.redirects_table.redirects'))
                    ->placeholder(__('seo.redirects_table.removed_410'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('status_code')->label(__('seo.redirects_table.type'))->badge()->sortable(),
                TextColumn::make('hits')->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label(__('seo.redirects_table.last_hit'))->since()->placeholder(__('seo.redirects_table.never'))->sortable(),
                IconColumn::make('is_automatic')
                    ->label(__('seo.redirects_table.automatic'))
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedBolt)
                    ->falseIcon(Heroicon::OutlinedUser)
                    ->trueColor('info')
                    ->falseColor('gray')
                    ->tooltip(fn (Redirect $record) => $record->is_automatic ? __('seo.redirects_table.auto_tip') : __('seo.redirects_table.admin_tip')),
                TextColumn::make('created_at')->label(__('seo.redirects_table.added'))->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status_code')->label(__('seo.redirects_table.type'))->options(RedirectType::class),
                TernaryFilter::make('is_automatic')->label(__('seo.redirects_table.created'))->trueLabel(__('seo.redirects_table.automatically'))->falseLabel(__('seo.redirects_table.admin')),
            ])
            ->emptyStateHeading(__('seo.redirects_table.no_redirects_yet'))
            ->emptyStateDescription(__('seo.redirects_table.when_article_category_url_changes_redirect'))
            ->recordActions([
                TableActions::menu([
                    Action::make('test')
                        ->label(__('seo.redirects_table.test'))
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->color('gray')
                        ->url(fn (Redirect $record) => tenant()?->url($record->from_path))
                        ->openUrlInNewTab(),
                    EditAction::make()
                        ->using(fn (Redirect $record, array $data, EditAction $action) => ActionErrors::run($action, fn () => app(RedirectService::class)->update($record, $data))),
                    DeleteAction::make()
                        ->using(fn (Redirect $record) => app(RedirectService::class)->delete($record)),
                ]),
            ]);
    }
}
