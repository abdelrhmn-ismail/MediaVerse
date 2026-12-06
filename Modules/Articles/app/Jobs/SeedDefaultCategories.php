<?php

declare(strict_types=1);

namespace Modules\Articles\Jobs;

use App\Models\Tenant;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Articles\Services\CategoryService;
use Stancl\Tenancy\Contracts\TenantWithDatabase;

/**
 * Creates the default categories of the site's niche (config articles.default_categories).
 * Part of the TenantCreated pipeline, right after the site database is migrated.
 */
class SeedDefaultCategories implements ShouldQueue
{
    use Queueable;

    public function __construct(public TenantWithDatabase $tenant)
    {
    }

    public function handle(): void
    {
        /** @var Tenant $site */
        $site = $this->tenant;

        $site->run(fn () => app(CategoryService::class)->seedDefaultsForNiche($site->niche));
    }
}
