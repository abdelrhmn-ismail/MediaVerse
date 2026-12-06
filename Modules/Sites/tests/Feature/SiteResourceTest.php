<?php

use App\Models\Tenant;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;
use Modules\Core\Enums\SiteNiche;
use Modules\Core\Enums\SiteStatus;
use Modules\Sites\Filament\Resources\Sites\Pages\CreateSite;
use Modules\Sites\Filament\Resources\Sites\Pages\EditSite;
use Modules\Sites\Filament\Resources\Sites\Pages\ListSites;

beforeEach(function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $this->undoRepeaterFake = Repeater::fake();
});

afterEach(function () {
    ($this->undoRepeaterFake)();
});

function siteForm(array $overrides = []): array
{
    return array_merge([
        'id' => 'gaming',
        'name' => 'Gaming',
        'niche' => SiteNiche::Gaming->value,
        'theme' => 'gaming',
        'status' => SiteStatus::Active->value,
        'domains' => [['domain' => 'gaming.mediaverse.localhost']],
    ], $overrides);
}

it('lists the sites', function () {
    $site = $this->createSite('finance');

    Livewire::test(ListSites::class)
        ->assertCanSeeTableRecords([$site]);
});

it('creates a site from the admin panel', function () {
    Livewire::test(CreateSite::class)
        ->fillForm(siteForm())
        ->call('create')
        ->assertHasNoFormErrors();

    $site = Tenant::with('domains')->find('gaming');

    expect($site)->not->toBeNull()
        ->and($site->primaryDomain())->toBe('gaming.mediaverse.localhost');
});

it('rejects invalid site ids, used domains and central domains', function (array $form, string $errorKey) {
    $this->createSite('finance');

    Livewire::test(CreateSite::class)
        ->fillForm(siteForm($form))
        ->call('create')
        ->assertHasFormErrors([$errorKey]);
})->with([
    'id with dash' => [['id' => 'my-site'], 'id'],
    'id already used' => [['id' => 'finance'], 'id'],
    'domain of another site' => [['domains' => [['domain' => 'finance.mediaverse.localhost']]], 'domains.0.domain'],
    'central domain' => [['domains' => [['domain' => 'admin.mediaverse.localhost']]], 'domains.0.domain'],
    'no domain' => [['domains' => []], 'domains'],
]);

it('edits a site and its domains', function () {
    $this->createSite('finance');

    Livewire::test(EditSite::class, ['record' => 'finance'])
        ->assertSchemaStateSet(['domains' => [['domain' => 'finance.mediaverse.localhost']]])
        ->fillForm(['name' => 'Finance Daily', 'niche' => SiteNiche::Business->value, 'domains' => [['domain' => 'finance.mediaverse.localhost'], ['domain' => 'markets.mediaverse.localhost']]])
        ->call('save')
        ->assertHasNoFormErrors();

    $site = Tenant::with('domains')->find('finance');

    expect($site->name)->toBe('Finance Daily')
        ->and($site->domains->pluck('domain')->all())
        ->toEqualCanonicalizing(['finance.mediaverse.localhost', 'markets.mediaverse.localhost']);
});
