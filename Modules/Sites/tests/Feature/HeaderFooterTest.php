<?php

declare(strict_types=1);

use App\Models\User;
use Livewire\Livewire;
use Modules\Core\Enums\SiteNiche;
use Modules\Sites\Filament\Pages\HeaderFooterSettings;
use Modules\Sites\Services\SiteSettingsService;

/** Header & footer settings (phase 11 step 6): footer texts and custom code on every page. */
beforeEach(function () {
    $this->withoutVite();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);
});

it('saves the footer texts and custom code from the site dashboard', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $this->get('http://admin.mediaverse.localhost/admin/site/finance/header-footer')->assertOk()->assertSee('Custom code');

    $this->openSiteDashboard($this->site);

    Livewire::test(HeaderFooterSettings::class)
        ->fillForm([
            'layout.footer_about' => 'Money news you can use.',
            'layout.copyright' => 'Copyright {year} {site} Media',
            'code.head' => '<meta name="mv-head-test" content="1">',
            'code.body_start' => '<noscript>mv-body-start</noscript>',
            'code.body_end' => '<script>window.mvBodyEnd = 1;</script>',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(SiteSettingsService::class)->get('code.head'))->toBe('<meta name="mv-head-test" content="1">');
    tenancy()->end();

    $html = $this->get('http://finance.mediaverse.localhost/')->assertOk()->getContent();

    expect($html)
        ->toContain('<meta name="mv-head-test" content="1">'."\n</head>")
        ->toContain('<noscript>mv-body-start</noscript>')
        ->toContain("<script>window.mvBodyEnd = 1;</script>\n</body>")
        ->toContain('Money news you can use.')
        ->toContain('Copyright '.date('Y').' Finance Media');
});

it('shows the default copyright line', function () {
    $this->withoutVite();

    $this->get('http://finance.mediaverse.localhost/')
        ->assertOk()
        ->assertSee('© '.date('Y').' Finance. All rights reserved.', false);
});

it('keeps the header & footer screen away from writers', function () {
    $this->actingAs(User::factory()->writer()->create());
    $this->openSiteDashboard($this->site);
    tenancy()->end();

    $this->get('/admin/site/finance/header-footer')->assertForbidden();
});
