<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Models\Tenant;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Modules\Core\Filament\NavGroups;
use Filament\PanelProvider;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Modules\Core\Filament\ModulesPlugin;
use Modules\Sites\Http\Middleware\InitializeSiteFromPanel;

/**
 * One site's dashboard: admin.{domain}/admin/site/{site}. Everything of that site and nothing else.
 *
 * Filament's tenancy only supplies the {site} part of the URL and the site menu: data is not scoped
 * by Filament (each site has its own database); InitializeSiteFromPanel starts the site's tenancy.
 */
class SitePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return PanelDefaults::apply($panel
            ->id('site')
            ->path('admin/site')
            ->brandName(fn () => tenancy()->initialized ? (string) tenant('name') : 'MediaVerse'))
            ->tenant(Tenant::class, slugAttribute: 'id')
            ->searchableTenantMenu()
            ->tenantMiddleware([InitializeSiteFromPanel::class], isPersistent: true)
            ->navigationGroups(NavGroups::make('Content', 'Media', 'Community', 'SEO tools', 'Analytics', 'Settings'))
            ->navigationItems([
                NavigationItem::make('all-sites')
                    ->label(fn (): string => __('nav.items.all_sites'))
                    ->url(fn (): string => filament()->getPanel('admin')->getUrl())
                    ->icon(Heroicon::OutlinedSquares2x2)
                    ->sort(-100),
            ])
            // Every module's site screens (those using RequiresSelectedSite) are registered automatically.
            ->plugin(ModulesPlugin::make()->site());
    }

    public function boot(): void
    {
        // Site data lives in the site's own database: no Filament query scoping by tenant.
        Resource::scopeToTenant(false);
    }
}
