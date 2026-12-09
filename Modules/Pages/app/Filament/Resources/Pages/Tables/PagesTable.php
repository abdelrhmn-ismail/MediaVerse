<?php

declare(strict_types=1);

namespace Modules\Pages\Filament\Resources\Pages\Tables;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Pages\Enums\PageStatus;
use Modules\Pages\Models\Page;
use Modules\Pages\Services\PageService;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->description(fn (Page $record): string => $record->url())
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('template')->badge()->color('gray')->toggleable(),
                TextColumn::make('published_at')->label(__('pages.pages_table.published'))->date()->placeholder('—')->sortable()->toggleable(),
                TextColumn::make('updated_at')->label(__('pages.pages_table.updated'))->since()->sortable(),
            ])
            ->defaultSort('title')
            ->filters([
                SelectFilter::make('status')->options(PageStatus::class),
            ])
            ->emptyStateHeading(__('pages.pages_table.no_pages_yet'))
            ->emptyStateDescription(__('pages.pages_table.add_pages_every_site_needs_about'))
            ->recordActions([
                TableActions::menu([
                    EditAction::make(),

                    Action::make('view')
                        ->label(__('pages.pages_table.view_site'))
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->url(fn (Page $record): ?string => tenant()?->url($record->path()))
                        ->openUrlInNewTab()
                        ->visible(fn (Page $record): bool => $record->isLive()),

                    DeleteAction::make()->using(fn (Page $record) => app(PageService::class)->delete($record)),
                ]),
            ]);
    }
}
