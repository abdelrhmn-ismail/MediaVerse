<?php

declare(strict_types=1);

namespace Modules\Sites\Services;

use App\Models\Tenant;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Modules\Core\Support\SiteMedia;
use Modules\Sites\Repositories\Contracts\SiteRepositoryInterface;

/**
 * Creating, updating and deleting sites.
 *
 * Creating a site also creates and migrates its own database
 * (stancl's TenantCreated pipeline, see TenancyServiceProvider).
 * Deleting a site drops that database.
 *
 * A site id cannot be "platform" or "sites": both are root folders on the media disk.
 */
class SiteService
{
    public function __construct(
        protected SiteRepositoryInterface $sites,
    ) {
    }

    /**
     * @param  array{id: string, name: string, theme: string, niche?: mixed, status?: mixed, settings?: array, domains?: array}  $data
     */
    public function create(array $data): Tenant
    {
        if (in_array($data['id'] ?? null, SiteMedia::RESERVED_ROOTS, true)) {
            throw ValidationException::withMessages(['id' => '"'.$data['id'].'" is used by the media storage. Pick another site ID.']);
        }

        $domains = $this->normalizeDomains($data['domains'] ?? []);

        /** @var Tenant $site */
        $site = $this->sites->create(Arr::except($data, ['domains']));

        $this->sites->syncDomains($site, $domains);

        return $site->load('domains');
    }

    /**
     * The site id cannot change (it names the database), so it is ignored here.
     */
    public function update(Tenant $site, array $data): Tenant
    {
        /** @var Tenant $site */
        $site = $this->sites->update($site, Arr::except($data, ['id', 'domains']));

        if (array_key_exists('domains', $data)) {
            $this->sites->syncDomains($site, $this->normalizeDomains($data['domains']));
        }

        return $site->load('domains');
    }

    public function delete(Tenant $site): void
    {
        $this->sites->delete($site);
    }

    public function domainIsTaken(string $domain, ?string $exceptSiteId = null): bool
    {
        return $this->sites->domainBelongsToAnotherSite($this->normalizeDomain($domain), $exceptSiteId);
    }

    /**
     * @return list<string>
     */
    protected function normalizeDomains(array $domains): array
    {
        return collect($domains)
            // Plain strings, or repeater items shaped like ['domain' => '...'].
            ->map(fn ($domain) => $this->normalizeDomain((string) (is_array($domain) ? ($domain['domain'] ?? '') : $domain)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    protected function normalizeDomain(string $domain): string
    {
        return strtolower(trim($domain));
    }
}
