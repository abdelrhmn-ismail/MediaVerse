<?php

declare(strict_types=1);

use App\Models\User;

/** Phase 18: the admin in English (default) and Arabic, switched per user from the user menu. */
const ADMIN_PANEL_URL = 'http://admin.mediaverse.localhost/admin';

beforeEach(function () {
    $this->withoutVite();
});

it('shows the admin in English by default', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(ADMIN_PANEL_URL)
        ->assertOk()
        ->assertSee('lang="en"', false)
        ->assertSee(trans('nav.items.all_sites', [], 'en'));
});

it('switches an admin to Arabic and back from the user menu', function () {
    $user = User::factory()->superAdmin()->create();
    $this->actingAs($user);

    $this->from(ADMIN_PANEL_URL.'/sites')->get(ADMIN_PANEL_URL.'/language/ar')->assertRedirect(ADMIN_PANEL_URL.'/sites');
    expect($user->fresh()->locale)->toBe('ar');

    $this->get(ADMIN_PANEL_URL)
        ->assertOk()
        ->assertSee('lang="ar"', false)
        ->assertSee('dir="rtl"', false)
        ->assertSee(trans('nav.items.all_sites', [], 'ar'));

    $this->get(ADMIN_PANEL_URL.'/language/en')->assertRedirect();
    expect($user->fresh()->locale)->toBe('en');
});

it('keeps the language of each admin separate', function () {
    $arabic = User::factory()->superAdmin()->create(['locale' => 'ar']);
    $english = User::factory()->superAdmin()->create();

    $this->actingAs($arabic)->get(ADMIN_PANEL_URL)->assertSee('dir="rtl"', false);
    $this->actingAs($english)->get(ADMIN_PANEL_URL)->assertDontSee('dir="rtl"', false);
});

it('refuses a language that is not configured', function () {
    $user = User::factory()->superAdmin()->create();

    $this->actingAs($user)->from(ADMIN_PANEL_URL)->get(ADMIN_PANEL_URL.'/language/xx')
        ->assertRedirect(ADMIN_PANEL_URL)
        ->assertSessionHasErrors('locale');
    expect($user->fresh()->locale)->not->toBe('xx');
});

it('needs a signed-in admin to switch language', function () {
    $this->get(ADMIN_PANEL_URL.'/language/ar')->assertRedirectContains('/admin/login');
});

it('opens the main screens of both panels in Arabic', function () {
    $this->createSite('finance');
    $this->actingAs(User::factory()->superAdmin()->create(['locale' => 'ar']));

    foreach (['', '/sites', '/integrations', '/seo-overview'] as $path) {
        $this->get(ADMIN_PANEL_URL.$path)->assertOk()->assertSee('dir="rtl"', false);
    }

    foreach (['', '/articles', '/categories', '/media', '/comments', '/seo-settings', '/analytics/overview', '/site-settings'] as $path) {
        $this->get(ADMIN_PANEL_URL.'/site/finance'.$path)->assertOk()->assertSee('dir="rtl"', false);
        tenancy()->end();
    }
});

it('shows Arabic validation messages to an Arabic admin', function () {
    app()->setLocale('ar');

    $message = validator(['title' => ''], ['title' => 'required'], [], ['title' => 'العنوان'])->errors()->first('title');

    expect($message)->toBe('حقل العنوان مطلوب.');
});

it('has every translation key in every admin language', function () {
    $this->artisan('lang:check')->assertExitCode(0);
});
