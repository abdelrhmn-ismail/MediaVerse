<?php

declare(strict_types=1);

namespace Modules\Core\Filament\Concerns;

/**
 * For Filament resources/pages that manage one site's content (articles, categories, ...).
 * They live in the site's own dashboard (admin/site/{site}) and need its tenancy.
 * A screen that returns true from editorsOnly() is hidden from writers (settings, categories, ...).
 */
trait RequiresSelectedSite
{
    public static function canAccess(): bool
    {
        return tenancy()->initialized && static::allowedForUser() && parent::canAccess();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return tenancy()->initialized && static::allowedForUser() && parent::shouldRegisterNavigation();
    }

    /** Writers only write articles; override to return true for screens only editors may use. */
    protected static function editorsOnly(): bool
    {
        return false;
    }

    protected static function allowedForUser(): bool
    {
        return ! static::editorsOnly() || (bool) auth()->user()?->canPublish();
    }
}
