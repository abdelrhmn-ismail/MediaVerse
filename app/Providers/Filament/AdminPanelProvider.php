<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Modules\Core\Filament\ModulesPlugin;
use Modules\Sites\Filament\SiteSwitcherPlugin;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            // The admin lives on the central domain only, never on a site domain.
            ->domains(config('tenancy.central_domains'))
            ->login()
            ->brandName('MediaVerse')
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
            ])
            ->navigationGroups(['Content', 'Audience', 'Analytics', 'Site', 'Platform'])
            ->sidebarCollapsibleOnDesktop()
            // Own look (resources/css/filament/admin/theme.css), built by Vite.
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font('Inter')
            // Every module's app/Filament/{Resources,Pages,Widgets} is registered automatically.
            ->plugin(ModulesPlugin::make())
            // "All sites / one site" dropdown; starts the selected site's tenancy on every request.
            ->plugin(SiteSwitcherPlugin::make())
            // The home dashboard is Modules\Analytics\Filament\Pages\Dashboard (registered by ModulesPlugin).
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
