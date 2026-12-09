<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Http\Middleware\SetAdminLocale;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Enums\ThemeMode;
use Filament\Panel;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * What the platform admin and the site dashboards share: central domain, login, look, middleware.
 */
class PanelDefaults
{
    public static function apply(Panel $panel): Panel
    {
        return $panel
            // The admin lives on the central domain only, never on a site domain.
            ->domains(config('tenancy.central_domains'))
            ->login()
            ->colors([
                'primary' => Color::Indigo,
                'gray' => Color::Slate,
            ])
            ->sidebarCollapsibleOnDesktop()
            // Own look (resources/css/filament/admin/theme.css), built by Vite.
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->font('Inter')
            // Light and dark mode: a sun/moon switch in the top bar, the choice is remembered.
            ->darkMode()
            ->defaultThemeMode(ThemeMode::Light)
            ->renderHook(PanelsRenderHook::GLOBAL_SEARCH_AFTER, fn () => view('filament.theme-toggle'))
            // Arabic font when the admin reads the panel in Arabic (right to left comes from Filament).
            ->renderHook(PanelsRenderHook::HEAD_END, fn (): string => app()->getLocale() === 'ar'
                ? '<link rel="preconnect" href="https://fonts.bunny.net"><link href="https://fonts.bunny.net/css?family=ibm-plex-sans-arabic:400,500,600,700&display=swap" rel="stylesheet">'
                : '')
            ->userMenuItems(self::languageItems())
            ->unsavedChangesAlerts()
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
            // Persistent: Livewire updates (forms, tables, actions) keep the admin's language too.
            ->middleware([SetAdminLocale::class], isPersistent: true)
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * One user menu item per other language of the admin (config('admin-locales')).
     *
     * @return array<string, Action>
     */
    protected static function languageItems(): array
    {
        $items = [];

        foreach ((array) config('admin-locales', []) as $code => $language) {
            $items['language-'.$code] = Action::make('language-'.$code)
                ->label((string) $language['native'])
                ->icon(Heroicon::OutlinedLanguage)
                ->url(fn (): string => url('/admin/language/'.$code))
                ->visible(fn (): bool => app()->getLocale() !== $code);
        }

        return $items;
    }
}
