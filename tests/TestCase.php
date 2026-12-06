<?php

namespace Tests;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function tearDown(): void
    {
        // Leave the central context and drop every site database created by the test.
        if ($this->app && $this->app->bound('tenancy')) {
            tenancy()->end();
            Tenant::query()->get()->each->delete();
        }

        parent::tearDown();
    }

    /**
     * Create a site with its own database and one domain.
     */
    protected function createSite(string $id, array $attributes = []): Tenant
    {
        $tenant = Tenant::create(array_merge([
            'id' => $id,
            'name' => ucfirst($id),
            'theme' => $id,
            'status' => Tenant::STATUS_ACTIVE,
        ], $attributes));

        $tenant->domains()->create(['domain' => "{$id}.mediaverse.localhost"]);

        return $tenant;
    }
}
