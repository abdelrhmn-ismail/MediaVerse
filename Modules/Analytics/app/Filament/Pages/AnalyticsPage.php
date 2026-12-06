<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Panel;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Modules\Analytics\Services\AnalyticsReportService;
use Modules\Analytics\Services\RollupService;
use UnitEnum;

/**
 * Base for the analytics pages: a period filter shared by every widget on the page,
 * and a "Refresh numbers" action (the widgets read daily roll-ups, built hourly).
 */
abstract class AnalyticsPage extends BaseDashboard
{
    use HasFiltersForm;

    protected static string|UnitEnum|null $navigationGroup = 'Analytics';

    public static function getRoutePath(Panel $panel): string
    {
        return '/'.static::getSlug($panel);
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('period')
                ->label('Period')
                ->options(AnalyticsReportService::PERIODS)
                ->default('30d')
                ->selectablePlaceholder(false),
        ]);
    }

    public function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 2];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('Refresh numbers')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->tooltip('Rebuild today\'s and yesterday\'s numbers now instead of waiting for the hourly roll-up.')
                ->action(function (RollupService $rollup): void {
                    $rollup->rollupSites([Carbon::today(), Carbon::yesterday()], tenant('id'));

                    Notification::make()->success()->title('Numbers refreshed')->send();

                    $this->redirect(static::getUrl(), navigate: true);
                }),
        ];
    }
}
