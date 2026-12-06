<?php

declare(strict_types=1);

namespace Modules\Sites\Services;

use App\Models\Tenant;
use Illuminate\Contracts\Session\Session;
use Illuminate\Database\Eloquent\Collection;
use Modules\Sites\Repositories\Contracts\SiteRepositoryInterface;

/**
 * The site selected in the admin panel ("All sites" when none).
 *
 * The choice is kept in the session; InitializeSelectedSite starts that
 * site's tenancy on every admin request, so content screens read and write
 * the selected site's database.
 */
class SiteContext
{
    public const SESSION_KEY = 'admin.selected_site';

    public function __construct(
        protected SiteRepositoryInterface $sites,
        protected Session $session,
    ) {
    }

    public function selectedId(): ?string
    {
        return $this->session->get(self::SESSION_KEY);
    }

    public function selected(): ?Tenant
    {
        $id = $this->selectedId();

        return $id === null ? null : $this->sites->find($id);
    }

    /**
     * Select a site, or "All sites" with null. Returns false for an unknown site.
     */
    public function select(?string $siteId): bool
    {
        if ($siteId === null) {
            $this->session->forget(self::SESSION_KEY);

            return true;
        }

        if ($this->sites->find($siteId) === null) {
            return false;
        }

        $this->session->put(self::SESSION_KEY, $siteId);

        return true;
    }

    /** @return Collection<int, Tenant> */
    public function switchableSites(): Collection
    {
        return $this->sites->allWithDomains();
    }

    /**
     * Start tenancy for the selected site. Clears a selection whose site was deleted.
     */
    public function initialize(): ?Tenant
    {
        $site = $this->selected();

        if ($site === null) {
            if ($this->selectedId() !== null) {
                $this->select(null);
            }

            return null;
        }

        tenancy()->initialize($site);

        return $site;
    }
}
