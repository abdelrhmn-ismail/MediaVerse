<?php

namespace Tests;

use App\Models\Tenant;
use Filament\Facades\Filament;
use Modules\Core\Enums\SiteStatus;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // No test may reach a real outside service (AI providers, Telegram, Google, prices...):
        // an HTTP call without Http::fake() fails the test.
        Http::preventStrayRequests();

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
    /**
     * Act as if inside a site's dashboard (admin/site/{site}): the "site" panel, that site as the
     * panel's tenant, and the site's tenancy started. Needed before Livewire tests of site screens.
     */
    protected function openSiteDashboard(Tenant $site): void
    {
        Filament::setCurrentPanel(Filament::getPanel('site'));
        Filament::setTenant($site, isQuiet: true);
        tenancy()->initialize($site);
    }

    /** Back to the platform admin (admin/...): no site. */
    protected function openPlatformAdmin(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Filament::setTenant(null, isQuiet: true);
        tenancy()->end();
    }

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
