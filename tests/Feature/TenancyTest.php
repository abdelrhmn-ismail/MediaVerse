<?php

use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

function databaseExists(string $name): bool
{
    return DB::connection('mysql')
        ->table('information_schema.schemata')
        ->where('schema_name', $name)
        ->exists();
}

it('creates a separate database for each site', function () {
    $this->createSite('finance');
    $this->createSite('gaming');

    $prefix = config('tenancy.database.prefix');

    expect(databaseExists($prefix.'finance'))->toBeTrue()
        ->and(databaseExists($prefix.'gaming'))->toBeTrue();
});

it('stores the site columns and settings', function () {
    $this->createSite('finance', [
        'name' => 'Finance Daily',
        'niche' => 'business',
        'settings' => ['primary_color' => '#0a7cff'],
    ]);

    $site = Tenant::find('finance');

    expect($site->name)->toBe('Finance Daily')
        ->and($site->theme)->toBe('finance')
        ->and($site->niche)->toBe(Modules\Core\Enums\SiteNiche::Business)
        ->and($site->settings)->toBe(['primary_color' => '#0a7cff'])
        ->and($site->isActive())->toBeTrue();
});

it('identifies the site from the domain and switches to its database', function () {
    $this->createSite('finance');
    $this->createSite('gaming');

    $this->get('http://finance.mediaverse.localhost/')
        ->assertOk()
        ->assertJson([
            'site' => 'finance',
            'database' => config('tenancy.database.prefix').'finance',
        ]);

    $this->get('http://gaming.mediaverse.localhost/')
        ->assertOk()
        ->assertJson(['site' => 'gaming']);
});

it('returns 404 for a domain that belongs to no site', function () {
    $this->get('http://unknown.mediaverse.localhost/')->assertNotFound();
});

it('sends the central domain to the admin panel', function () {
    $this->get('http://admin.mediaverse.localhost/')
        ->assertRedirect('/admin');
});

it('keeps each site cache separate', function () {
    $finance = $this->createSite('finance');
    $gaming = $this->createSite('gaming');

    tenancy()->initialize($finance);
    Cache::put('homepage', 'finance-home');

    tenancy()->initialize($gaming);
    expect(Cache::get('homepage'))->toBeNull();
    Cache::put('homepage', 'gaming-home');

    tenancy()->initialize($finance);
    expect(Cache::get('homepage'))->toBe('finance-home');

    tenancy()->end();
    expect(Cache::get('homepage'))->toBeNull();
});

it('serves the admin panel only on the central domain', function () {
    $this->createSite('finance');

    $this->get('http://admin.mediaverse.localhost/admin/login')->assertOk();
    $this->get('http://finance.mediaverse.localhost/admin/login')->assertNotFound();
});
