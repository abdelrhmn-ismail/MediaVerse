<?php

declare(strict_types=1);

namespace Modules\Sites\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Route;
use Modules\Sites\Http\Controllers\SwitchSiteController;
use Modules\Sites\Http\Middleware\InitializeSelectedSite;
use Modules\Sites\Services\SiteContext;

/**
 * "All sites / one site" dropdown at the top of the admin sidebar.
 */
class SiteSwitcherPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'site-switcher';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->middleware([InitializeSelectedSite::class], isPersistent: true)
            ->authenticatedRoutes(function (Panel $panel): void {
                Route::get('switch-site/{site?}', SwitchSiteController::class)->name('switch-site');
            })
            ->renderHook(
                PanelsRenderHook::SIDEBAR_NAV_START,
                fn () => view('sites::filament.site-switcher', [
                    'selected' => tenancy()->initialized ? tenant() : null,
                    'sites' => app(SiteContext::class)->switchableSites(),
                    'panel' => $panel,
                ]),
            );
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
