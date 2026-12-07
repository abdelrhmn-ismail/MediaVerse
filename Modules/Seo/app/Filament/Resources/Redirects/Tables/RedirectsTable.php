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
                TextColumn::make('from_path')->label('Old path')->searchable()->sortable()->copyable()->wrap(),
                TextColumn::make('to_path')
                    ->label('Redirects to')
                    ->placeholder('Removed (410)')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('status_code')->label('Type')->badge()->sortable(),
                TextColumn::make('hits')->numeric()->sortable(),
                TextColumn::make('last_hit_at')->label('Last hit')->since()->placeholder('Never')->sortable(),
                IconColumn::make('is_automatic')
                    ->label('Automatic')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedBolt)
                    ->falseIcon(Heroicon::OutlinedUser)
                    ->trueColor('info')
                    ->falseColor('gray')
                    ->tooltip(fn (Redirect $record) => $record->is_automatic ? 'Created when the URL of an article or category changed' : 'Added by an admin'),
                TextColumn::make('created_at')->label('Added')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status_code')->label('Type')->options(RedirectType::class),
                TernaryFilter::make('is_automatic')->label('Created')->trueLabel('Automatically')->falseLabel('By an admin'),
            ])
            ->emptyStateHeading('No redirects yet')
            ->emptyStateDescription('When an article or category URL changes, a redirect from the old URL is added here automatically. Missing URLs from the 404 monitor can be redirected too.')
            ->recordActions([
                TableActions::menu([
                    Action::make('test')
                        ->label('Test')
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
