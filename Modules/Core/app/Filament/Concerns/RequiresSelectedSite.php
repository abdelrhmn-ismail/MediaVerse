<?php

declare(strict_types=1);

namespace Modules\Core\Filament\Concerns;

/**
 * For Filament resources/pages that manage one site's content (articles, categories, ...).
 * They are hidden and inaccessible until a site is picked in the site switcher.
 */
trait RequiresSelectedSite
{
    public static function canAccess(): bool
    {
        return tenancy()->initialized && parent::canAccess();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return tenancy()->initialized && parent::shouldRegisterNavigation();
    }
}
