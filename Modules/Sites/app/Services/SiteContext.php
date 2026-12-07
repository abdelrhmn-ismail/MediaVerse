<?php

declare(strict_types=1);

namespace Modules\Sites\Services;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;
use Modules\Sites\Repositories\Contracts\SiteRepositoryInterface;

/**
 * The sites shown in the platform admin (all-sites dashboard, health, attention list).
 * Each site's own screens live in its dashboard: admin/site/{site} (SitePanelProvider).
 */
class SiteContext
{
    public function __construct(
        protected SiteRepositoryInterface $sites,
    ) {
    }

    /** @return Collection<int, Tenant> */
    public function switchableSites(): Collection
    {
        return $this->sites->allWithDomains();
    }

    /** URL of a site's dashboard home: admin/site/{site}. */
    public static function dashboardUrl(Tenant|string $site): string
    {
        return filament()->getPanel('site')->route('pages.home', ['tenant' => $site instanceof Tenant ? $site->getTenantKey() : $site]);
    }
}
