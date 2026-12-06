<?php

declare(strict_types=1);

namespace Modules\Sites\Repositories\Eloquent;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Sites\Repositories\Contracts\SiteRepositoryInterface;
use Stancl\Tenancy\Database\Models\Domain;

/**
 * @extends BaseRepository<Tenant>
 */
class SiteRepository extends BaseRepository implements SiteRepositoryInterface
{
    protected string $model = Tenant::class;

    public function allWithDomains(): Collection
    {
        return $this->query()->with('domains')->orderBy('name')->get();
    }

    public function domainBelongsToAnotherSite(string $domain, ?string $exceptSiteId = null): bool
    {
        return Domain::query()
            ->where('domain', $domain)
            ->when($exceptSiteId, fn ($query) => $query->where('tenant_id', '!=', $exceptSiteId))
            ->exists();
    }

    public function syncDomains(Tenant $site, array $domains): void
    {
        $site->domains()->whereNotIn('domain', $domains)->delete();

        $existing = $site->domains()->pluck('domain')->all();

        foreach (array_diff($domains, $existing) as $domain) {
            $site->domains()->create(['domain' => $domain]);
        }

        $site->unsetRelation('domains');
    }
}
