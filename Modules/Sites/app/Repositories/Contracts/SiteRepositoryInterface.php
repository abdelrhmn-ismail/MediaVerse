<?php

declare(strict_types=1);

namespace Modules\Sites\Repositories\Contracts;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Tenant>
 */
interface SiteRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Tenant> */
    public function allWithDomains(): Collection;

    /**
     * Whether the domain is already used by a site other than $exceptSiteId.
     */
    public function domainBelongsToAnotherSite(string $domain, ?string $exceptSiteId = null): bool;

    /**
     * Make the site's domains exactly the given list (keeps existing rows, adds new, removes missing).
     *
     * @param  list<string>  $domains
     */
    public function syncDomains(Tenant $site, array $domains): void;
}
