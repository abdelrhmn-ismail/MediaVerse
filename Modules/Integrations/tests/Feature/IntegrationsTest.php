<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Integrations\Enums\IntegrationStatus;
use Modules\Integrations\Filament\Pages\AiIntegrations;
use Modules\Integrations\Filament\Pages\IntegrationsOverview;
use Modules\Integrations\Filament\Pages\StorageIntegrations;
use Modules\Integrations\Services\IntegrationService;

/** Phase 16: outside services' keys are entered in the admin, encrypted, and applied to config. */

function integrations(): IntegrationService
{
    return app(IntegrationService::class);
}

it('saves values encrypted and applies them to config', function () {
    integrations()->save('ai_groq', ['enabled' => true, 'api_key' => 'gsk_secret_1234', 'models' => ['openai/gpt-oss-20b']]);

    expect(config('newsroom.providers.groq.key'))->toBe('gsk_secret_1234')
        ->and(config('newsroom.providers.groq.models'))->toBe(['openai/gpt-oss-20b']);

    $raw = (string) DB::connection(config('tenancy.database.central_connection'))->table('integration_settings')->where('key', 'ai_groq')->value('values');
    expect($raw)->not->toContain('gsk_secret_1234');

    // A fresh request reads them back from the database.
    config()->set('newsroom.providers.groq.key', null);
    app()->forgetInstance(IntegrationService::class);
    integrations()->apply();

    expect(config('newsroom.providers.groq.key'))->toBe('gsk_secret_1234');
});

it('keeps a saved secret when the field is left empty, and never puts it in the form', function () {
    integrations()->save('ai_groq', ['enabled' => true, 'api_key' => 'gsk_secret_1234', 'models' => ['m']]);
    integrations()->save('ai_groq', ['enabled' => true, 'api_key' => '', 'models' => ['m', 'n']]);

    expect(integrations()->saved('ai_groq')['api_key'])->toBe('gsk_secret_1234')
        ->and(integrations()->saved('ai_groq')['models'])->toBe(['m', 'n'])
        ->and(integrations()->formState('ai_groq')['api_key'])->toBeNull();
});

it('marks a changed integration as not tested and keeps the test result', function () {
    Http::fake(['https://api.unsplash.com/*' => Http::response(['total' => 42, 'results' => []])]);

    expect(integrations()->status('unsplash'))->toBe(IntegrationStatus::NotSet);

    integrations()->save('unsplash', ['access_key' => 'abcd1234', 'app_name' => 'mediaverse']);
    expect(integrations()->status('unsplash'))->toBe(IntegrationStatus::NotTested);

    expect(integrations()->test('unsplash')->ok)->toBeTrue()
        ->and(integrations()->status('unsplash'))->toBe(IntegrationStatus::Connected);

    integrations()->save('unsplash', ['access_key' => 'efgh5678']);
    expect(integrations()->status('unsplash'))->toBe(IntegrationStatus::NotTested);
});

it('switches media to R2 only when R2 is fully set up and turned on', function () {
    integrations()->save('storage_r2', ['use_for_media' => true, 'bucket' => 'media-verse']);
    expect(config('media.disk'))->toBe('public');

    integrations()->save('storage_r2', [
        'use_for_media' => true,
        'access_key_id' => 'id',
        'secret_access_key' => 'secret',
        'endpoint' => 'https://example.r2.cloudflarestorage.com',
        'public_url' => 'https://media.example.com/',
    ]);

    expect(config('media.disk'))->toBe('r2')
        ->and(config('filesystems.disks.r2.url'))->toBe('https://media.example.com');

    integrations()->clear('storage_r2');
    expect(config('media.disk'))->toBe('public')
        ->and(integrations()->saved('storage_r2'))->toBe([]);
});

it('keeps secrets out of failed test messages', function () {
    Http::fake(['https://api.unsplash.com/*' => fn () => throw new RuntimeException('bad key abcd1234 sent')]);

    integrations()->save('unsplash', ['access_key' => 'abcd1234']);
    $result = integrations()->test('unsplash');

    expect($result->ok)->toBeFalse()
        ->and($result->message)->not->toContain('abcd1234');
});

it('shows the pages to super admins only, without saved secrets', function () {
    integrations()->save('ai_groq', ['enabled' => true, 'api_key' => 'gsk_secret_1234', 'models' => ['m']]);

    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(IntegrationsOverview::class)->assertOk();
    Livewire::test(StorageIntegrations::class)->assertOk();
    Livewire::test(AiIntegrations::class)
        ->assertOk()
        ->assertDontSee('gsk_secret_1234')
        ->assertSee('1234');

    $this->actingAs(User::factory()->writer()->create());

    expect(AiIntegrations::canAccess())->toBeFalse()
        ->and(IntegrationsOverview::canAccess())->toBeFalse();
});

it('saves a tab from the page and keeps the secret when left empty', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(AiIntegrations::class)
        ->set('data.ai_groq.api_key', 'gsk_from_form_9999')
        ->set('data.ai_groq.models', ['openai/gpt-oss-20b'])
        ->call('save')
        ->assertHasNoErrors();

    expect(config('newsroom.providers.groq.key'))->toBe('gsk_from_form_9999');

    Livewire::test(AiIntegrations::class)->call('save')->assertHasNoErrors();

    expect(integrations()->saved('ai_groq')['api_key'])->toBe('gsk_from_form_9999');
});

it('keeps what the provider says is left, next to the own count', function () {
    Http::fake(['https://api.groq.com/*' => Http::response(
        ['choices' => [['message' => ['content' => 'OK'], 'finish_reason' => 'stop']], 'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 2]],
        200,
        ['x-ratelimit-limit-requests' => '1000', 'x-ratelimit-remaining-requests' => '990', 'x-ratelimit-limit-tokens' => '8000', 'x-ratelimit-remaining-tokens' => '7900'],
    )]);

    integrations()->save('ai_groq', ['enabled' => true, 'api_key' => 'gsk_secret_1234', 'models' => ['openai/gpt-oss-20b'], 'daily_requests' => 1000]);
    expect(integrations()->test('ai_groq')->ok)->toBeTrue();

    $row = app(\Modules\Newsroom\Services\AiService::class)->status('groq')[0];

    expect($row['requests'])->toBe(1)
        ->and($row['requests_left'])->toBe(999)
        ->and($row['provider_limits']['requests_remaining'])->toBe(990)
        ->and($row['provider_limits']['tokens_limit'])->toBe(8000);
});
