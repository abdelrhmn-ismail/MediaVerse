<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Lists the site themes: every folder in resources/themes except "base",
 * plus the themes declared in config('core.themes') that are not built yet.
 */
class Themes
{
    public const BASE = 'base';

    /**
     * @return array<string, string> theme key => label
     */
    public static function options(): array
    {
        $folders = File::isDirectory(self::path())
            ? array_map('basename', File::directories(self::path()))
            : [];

        return collect(config('core.themes', []))
            ->merge($folders)
            ->reject(fn (string $theme) => $theme === self::BASE)
            ->unique()
            ->sort()
            ->mapWithKeys(fn (string $theme) => [$theme => Str::headline($theme)])
            ->all();
    }

    public static function exists(string $theme): bool
    {
        return array_key_exists($theme, self::options());
    }

    public static function path(string $theme = ''): string
    {
        return resource_path('themes'.($theme !== '' ? DIRECTORY_SEPARATOR.$theme : ''));
    }
}
