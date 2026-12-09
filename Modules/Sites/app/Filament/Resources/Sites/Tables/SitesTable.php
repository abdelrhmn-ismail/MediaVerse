<?php

declare(strict_types=1);

namespace Modules\Sites\Filament\Resources\Sites\Tables;

use App\Models\Tenant;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Core\Enums\SiteStatus;
use Modules\Core\Filament\Tables\TableActions;
use Modules\Sites\Services\SiteContext;
use Modules\Sites\Services\SiteService;

class SitesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('domains'))
            ->columns([
                TextColumn::make('name')
                    ->description(fn (Tenant $record) => $record->id)
                    ->searchable(['name', 'id'])
                    ->sortable(),

                TextColumn::make('domains.domain')
                    ->label(__('sites.sites_table.domains'))
                    ->badge()
                    ->color('gray'),

                TextColumn::make('niche')
                    ->sortable(),

                TextColumn::make('theme')
                    ->badge()
                    ->color('info'),

                TextColumn::make('status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at')
            ->filters([
                SelectFilter::make('status')->options(SiteStatus::class),
            ])
            // Clicking a site opens its own dashboard.
            ->recordUrl(fn (Tenant $record) => SiteContext::dashboardUrl($record))
            ->recordActions([
                TableActions::menu([
                    Action::make('dashboard')
                        ->label(__('sites.sites_table.open_dashboard'))
                        ->icon(Heroicon::OutlinedSquares2x2)
                        ->url(fn (Tenant $record) => SiteContext::dashboardUrl($record)),

                    Action::make('open')
                        ->label(__('sites.sites_table.open_site'))
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->color('gray')
                        ->url(fn (Tenant $record) => $record->url())
                        ->openUrlInNewTab()
                        ->visible(fn (Tenant $record) => $record->url() !== null),

                    EditAction::make(),

                    DeleteAction::make()
                        ->using(fn (Tenant $record) => app(SiteService::class)->delete($record))
                        ->modalHeading(fn (Tenant $record) => __('sites.sites_table.delete_heading', ['name' => $record->name]))
                        ->modalDescription(__('sites.sites_table.permanently_deletes_site_domains_whole_database')),
                ]),
            ]);
    }
}
