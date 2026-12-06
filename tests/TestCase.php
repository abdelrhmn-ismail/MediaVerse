<?php

namespace Tests;

use App\Models\Tenant;
use Modules\Core\Enums\SiteStatus;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // A test that crashed earlier may have left site databases behind.
        $this->dropSiteDatabases();
    }

    protected function tearDown(): void
    {
        if ($this->app) {
            tenancy()->end();
            $this->dropSiteDatabases();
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
            'status' => SiteStatus::Active,
        ], $attributes));

        $tenant->domains()->create(['domain' => "{$id}.mediaverse.localhost"]);

        return $tenant;
    }

    /**
     * Drop every database that uses the test site prefix (mv_test_tenant_*).
     */
    protected function dropSiteDatabases(): void
    {
        $prefix = config('tenancy.database.prefix');
        $central = DB::connection(config('tenancy.database.central_connection'));

        $databases = $central->table('information_schema.schemata')
            ->where('schema_name', 'like', str_replace('_', '\_', $prefix).'%')
            ->pluck('schema_name as name');

        foreach ($databases as $database) {
            $central->statement("DROP DATABASE IF EXISTS `{$database}`");
        }
    }
}
