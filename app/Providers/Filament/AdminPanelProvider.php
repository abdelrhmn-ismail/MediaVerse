<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Panel;
use Modules\Core\Filament\NavGroups;
use Filament\PanelProvider;
use Modules\Core\Filament\ModulesPlugin;

/**
 * Platform admin (admin.{domain}/admin): all sites at once. Sites, admin users, the all-sites
 * dashboard, search across sites, platform health. Each site has its own dashboard: SitePanelProvider.
 */
class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return PanelDefaults::apply($panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('MediaVerse'))
            ->navigationGroups(NavGroups::make('Platform', 'Integrations'))
            // Every module's platform screens (those without RequiresSelectedSite) are registered automatically.
            // The home dashboard is Modules\Analytics\Filament\Pages\Dashboard.
            ->plugin(ModulesPlugin::make()->platform());
    }
}
