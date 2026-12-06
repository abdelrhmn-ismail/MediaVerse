<?php

declare(strict_types=1);

namespace Modules\Core\Tenancy;

use Modules\Core\Themes\ThemeManager;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

/**
 * Activates the site's theme whenever tenancy starts (site requests, admin site switcher, jobs).
 */
class ThemeBootstrapper implements TenancyBootstrapper
{
    public function __construct(protected ThemeManager $themes)
    {
    }

    public function bootstrap(Tenant $tenant): void
    {
        $this->themes->activate($tenant->getAttribute('theme'));
    }

    public function revert(): void
    {
        $this->themes->deactivate();
    }
}
