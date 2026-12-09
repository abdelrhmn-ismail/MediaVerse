<?php

declare(strict_types=1);

namespace Modules\Core\Filament\Concerns;

use Illuminate\Contracts\Support\Htmlable;

/**
 * Title and sidebar label of an admin page from the translation files:
 * "{static::$lang}.title" and ".nav" (defaults to the title), e.g.
 * protected static string $lang = 'newsroom.story_ideas' → resources/lang/{en,ar}/newsroom.php.
 */
trait TranslatedPage
{
    public static function getNavigationLabel(): string
    {
        foreach (['nav', 'title'] as $part) {
            if (trans()->has(static::$lang.'.'.$part)) {
                return (string) __(static::$lang.'.'.$part);
            }
        }

        return parent::getNavigationLabel();
    }

    public function getTitle(): string|Htmlable
    {
        return trans()->has(static::$lang.'.title') ? (string) __(static::$lang.'.title') : parent::getTitle();
    }
}
