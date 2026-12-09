<?php

declare(strict_types=1);

namespace Modules\Core\Filament\Concerns;

/**
 * Labels of an admin resource from the translation files: "{static::$lang}.model" (one),
 * ".plural" (many) and ".nav" (sidebar, defaults to the plural), e.g.
 * protected static string $lang = 'articles.article' → resources/lang/{en,ar}/articles.php.
 */
trait TranslatedResource
{
    public static function getModelLabel(): string
    {
        return trans()->has(static::$lang.'.model') ? (string) __(static::$lang.'.model') : parent::getModelLabel();
    }

    public static function getPluralModelLabel(): string
    {
        return trans()->has(static::$lang.'.plural') ? (string) __(static::$lang.'.plural') : parent::getPluralModelLabel();
    }

    public static function getNavigationLabel(): string
    {
        return trans()->has(static::$lang.'.nav') ? (string) __(static::$lang.'.nav') : \Illuminate\Support\Str::ucfirst(static::getPluralModelLabel());
    }
}
