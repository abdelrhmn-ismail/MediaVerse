<?php

declare(strict_types=1);

namespace Modules\Core\Themes;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Modules\Core\Support\SiteMedia;

/**
 * Points the "theme::" view namespace and <x-theme::...> components at the active
 * site's theme folder, falling back to resources/themes/base.
 *
 *   view('theme::pages.article')  →  resources/themes/{theme}/views/pages/article.blade.php
 *                                     (or resources/themes/base/views/pages/article.blade.php)
 */
class ThemeManager
{
    public const BASE = 'base';

    protected ?string $active = null;

    public function activate(?string $theme): void
    {
        $theme = $theme && is_dir($this->viewsPath($theme)) ? $theme : self::BASE;

        $paths = array_values(array_unique([$this->viewsPath($theme), $this->viewsPath(self::BASE)]));

        View::replaceNamespace('theme', $paths);
        // Resolved view names are cached by the finder; forget them when the theme changes.
        View::getFinder()->flush();

        $this->active = $theme;

        View::share('theme', $theme);
    }

    public function deactivate(): void
    {
        View::replaceNamespace('theme', [$this->viewsPath(self::BASE)]);
        View::getFinder()->flush();
        View::share('theme', self::BASE);

        $this->active = null;
    }

    public function active(): ?string
    {
        return $this->active;
    }

    /** Registered once at boot: <x-theme::name /> → view "theme::components.name", resolved at runtime. */
    public static function registerComponents(): void
    {
        View::addNamespace('theme', resource_path('themes/'.self::BASE.'/views'));
        Blade::anonymousComponentNamespace('theme::components', 'theme');
    }

    /** Public URL of a file on the site media disk, or null. */
    public static function mediaUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        return str_starts_with($path, 'http') ? $path : Storage::disk(SiteMedia::DISK)->url($path);
    }

    protected function viewsPath(string $theme): string
    {
        return resource_path("themes/{$theme}/views");
    }
}
