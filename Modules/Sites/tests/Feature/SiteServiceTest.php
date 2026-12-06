<?php

use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\SiteNiche;
use Modules\Core\Enums\SiteStatus;
use Modules\Sites\Services\SiteService;

function siteDatabaseExists(string $siteId): bool
{
    return DB::connection('mysql')->table('information_schema.schemata')
        ->where('schema_name', config('tenancy.database.prefix').$siteId)
        ->exists();
}

function siteData(array $overrides = []): array
{
    return array_merge([
        'id' => 'finance',
        'name' => 'Finance',
        'theme' => 'finance',
        'niche' => SiteNiche::Business,
        'status' => SiteStatus::Active,
        'domains' => ['finance.mediaverse.localhost'],
    ], $overrides);
}

it('creates a site with its database and domains', function () {
    $site = app(SiteService::class)->create(siteData([
        'domains' => [' Finance.MediaVerse.localhost ', 'money.mediaverse.localhost', 'money.mediaverse.localhost'],
        'settings' => ['tagline' => 'Markets today'],
    ]));

    expect($site->domains->pluck('domain')->all())
        ->toEqualCanonicalizing(['finance.mediaverse.localhost', 'money.mediaverse.localhost'])
        ->and($site->settings)->toBe(['tagline' => 'Markets today'])
        ->and(siteDatabaseExists('finance'))->toBeTrue();
});

it('updates a site and syncs its domains without changing the id', function () {
    $service = app(SiteService::class);
    $site = $service->create(siteData(['domains' => ['finance.mediaverse.localhost', 'old.mediaverse.localhost']]));

    $service->update($site, [
        'id' => 'renamed',
        'name' => 'Finance Daily',
        'domains' => ['finance.mediaverse.localhost', 'new.mediaverse.localhost'],
    ]);

    $site = Tenant::with('domains')->find('finance');

    expect($site->name)->toBe('Finance Daily')
        ->and($site->domains->pluck('domain')->all())
        ->toEqualCanonicalizing(['finance.mediaverse.localhost', 'new.mediaverse.localhost'])
        ->and(Tenant::find('renamed'))->toBeNull();
});

it('deletes a site together with its database', function () {
    $service = app(SiteService::class);
    $site = $service->create(siteData());

    $service->delete($site);

    expect(Tenant::find('finance'))->toBeNull()
        ->and(siteDatabaseExists('finance'))->toBeFalse();
});

it('knows when a domain belongs to another site', function () {
    $service = app(SiteService::class);
    $service->create(siteData());

    expect($service->domainIsTaken('FINANCE.mediaverse.localhost'))->toBeTrue()
        ->and($service->domainIsTaken('finance.mediaverse.localhost', 'finance'))->toBeFalse()
        ->and($service->domainIsTaken('gaming.mediaverse.localhost'))->toBeFalse();
});
