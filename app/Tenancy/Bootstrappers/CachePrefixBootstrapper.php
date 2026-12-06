<?php

declare(strict_types=1);

namespace App\Tenancy\Bootstrappers;

use Illuminate\Cache\CacheManager;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

/**
 * Gives every site its own cache key prefix.
 *
 * Stancl's CacheTenancyBootstrapper relies on cache tags, which the database and file
 * stores do not support. Prefixing works with every store that has setPrefix().
 */
class CachePrefixBootstrapper implements TenancyBootstrapper
{
    /** @var array<string, string> Original prefix per store, restored on revert. */
    protected array $originalPrefixes = [];

    public function __construct(protected CacheManager $cache)
    {
    }

    public function bootstrap(Tenant $tenant): void
    {
        $store = $this->cache->store()->getStore();

        if (! method_exists($store, 'setPrefix')) {
            return;
        }

        $name = $this->cache->getDefaultDriver();
        $this->originalPrefixes[$name] ??= $store->getPrefix();

        $store->setPrefix($this->originalPrefixes[$name].'tenant_'.$tenant->getTenantKey().'_');
    }

    public function revert(): void
    {
        foreach ($this->originalPrefixes as $name => $prefix) {
            $this->cache->store($name)->getStore()->setPrefix($prefix);
        }

        $this->originalPrefixes = [];
    }
}
