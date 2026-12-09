<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Filament\Support\Icons\Heroicon;
use Modules\Analytics\Filament\Widgets\RealtimeWidget;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;

class Realtime extends AnalyticsPage
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.realtime';

    protected static ?string $slug = 'analytics/realtime';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedSignal;

    protected static ?int $navigationSort = 1;

    public function getWidgets(): array
    {
        return [RealtimeWidget::make(['withFeed' => true])];
    }

    // Realtime has no period: no filter form, no roll-up action.
    public function content(\Filament\Schemas\Schema $schema): \Filament\Schemas\Schema
    {
        return $schema->components([$this->getWidgetsContentComponent()]);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getSubheading(): ?string
    {
        return __('analytics.realtime.live_who_site_last_5_minutes');
    }
}
