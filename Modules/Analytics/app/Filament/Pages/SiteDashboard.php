<?php

declare(strict_types=1);

namespace Modules\Analytics\Filament\Pages;

use Illuminate\Contracts\Support\Htmlable;
use Modules\Core\Filament\Concerns\RequiresSelectedSite;
use Modules\Core\Filament\Concerns\TranslatedPage;

/**
 * Home of a site's dashboard (admin/site/{site}): the site's traffic, content queue and SEO at a glance.
 * The platform admin's home is Dashboard (all sites).
 */
class SiteDashboard extends Dashboard
{
    use RequiresSelectedSite;
    use TranslatedPage;

    protected static string $lang = 'analytics.site_dashboard';

    protected static ?string $slug = 'home';

    public function getTitle(): string|Htmlable
    {
        return (string) tenant('name');
    }
}
