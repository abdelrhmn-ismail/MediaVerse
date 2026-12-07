<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Core\Enums\SiteNiche;
use Modules\Pages\Enums\MenuItemType;
use Modules\Pages\Enums\MenuLocation;
use Modules\Pages\Enums\PageStatus;
use Modules\Pages\Enums\PageTemplate;
use Modules\Pages\Filament\Resources\Pages\Pages\CreatePage;
use Modules\Pages\Filament\Resources\Pages\Pages\EditPage;
use Modules\Pages\Models\MenuItem;
use Modules\Pages\Models\Page;
use Modules\Pages\Services\MenuService;
use Modules\Pages\Services\PageService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 11 step 4: static pages per site at "/{slug}", with SEO and in the sitemap. */
beforeEach(function () {
    $this->withoutVite();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);
    $this->url = fn (string $path = '/') => 'http://finance.mediaverse.localhost'.$path;
});

it('creates, updates and deletes pages through the service', function () {
    tenancy()->initialize($this->site);
    $service = app(PageService::class);

    $about = $service->create([
        'title' => 'About us',
        'body' => '<p>Who we are.</p>',
        'status' => PageStatus::Published,
        'seo' => ['meta_description' => 'Who we are and how we work.'],
    ]);

    expect($about->slug)->toBe('about-us')
        ->and($about->template)->toBe(PageTemplate::Default)
        ->and($about->published_at)->not->toBeNull()
        ->and($about->isLive())->toBeTrue()
        ->and($about->seo->meta_description)->toBe('Who we are and how we work.');

    // Same slug again: made unique among pages.
    $draft = $service->create(['title' => 'About us', 'status' => PageStatus::Draft]);
    expect($draft->slug)->toBe('about-us-2')->and($draft->published_at)->toBeNull()->and($draft->isLive())->toBeFalse();

    $service->update($about, ['title' => 'About', 'slug' => 'about', 'template' => PageTemplate::FullWidth->value]);
    expect($about->fresh()->slug)->toBe('about')->and($about->fresh()->template)->toBe(PageTemplate::FullWidth);

    // Deleting a page removes its menu links and its SEO data.
    app(MenuService::class)->save(MenuLocation::Footer, [['type' => MenuItemType::Page->value, 'page_id' => $about->id]]);
    $service->delete($about);

    expect(Page::count())->toBe(1)
        ->and(MenuItem::count())->toBe(0)
        ->and(\Modules\Seo\Models\SeoMeta::where('seoable_type', $about->getMorphClass())->where('seoable_id', $about->id)->exists())->toBeFalse();
});

it('refuses a slug used by a category or by the site itself', function () {
    tenancy()->initialize($this->site);
    $service = app(PageService::class);

    expect(fn () => $service->create(['title' => 'Crypto', 'status' => PageStatus::Published]))->toThrow(ValidationException::class)
        ->and(fn () => $service->create(['title' => 'Bitcoin guide', 'slug' => 'bitcoin']))->toThrow(ValidationException::class)
        ->and(fn () => $service->create(['title' => 'Search tips', 'slug' => 'search']))->toThrow(ValidationException::class)
        ->and(fn () => $service->create(['title' => 'Newsletter']))->toThrow(ValidationException::class)
        ->and(Page::count())->toBe(0);

    $page = $service->create(['title' => 'Privacy policy']);
    expect(fn () => $service->update($page, ['slug' => 'feed']))->toThrow(ValidationException::class)
        ->and($page->fresh()->slug)->toBe('privacy-policy');
});

it('shows published pages on the site with their SEO and keeps categories working', function () {
    $this->site->run(function () {
        app(SiteSettingsService::class)->save(['contact' => ['email' => 'desk@finance.example', 'phone' => '+1 555 0100']]);

        $service = app(PageService::class);
        $service->create([
            'title' => 'About us',
            'slug' => 'about',
            'body' => '<p>An independent newsroom.</p>',
            'status' => PageStatus::Published,
            'seo' => ['meta_title' => 'About Finance', 'meta_description' => 'The team behind the site.'],
        ]);
        $service->create(['title' => 'Contact', 'body' => '<p>Write to us.</p>', 'template' => PageTemplate::Contact, 'status' => PageStatus::Published]);
        $service->create(['title' => 'Secret plans', 'body' => '<p>Not yet.</p>', 'status' => PageStatus::Draft]);
    });

    $this->get(($this->url)('/about'))
        ->assertOk()
        ->assertSee('An independent newsroom.', false)
        ->assertSee('<title>About Finance | Finance</title>', false)
        ->assertSee('name="description" content="The team behind the site."', false)
        ->assertSee('rel="canonical" href="http://finance.mediaverse.localhost/about"', false)
        ->assertSee('"@type":"AboutPage"', false)
        ->assertSee('"@type":"BreadcrumbList"', false);
    tenancy()->end();

    $this->get(($this->url)('/contact'))
        ->assertOk()
        ->assertSee('Write to us.', false)
        ->assertSee('mailto:desk@finance.example', false)
        ->assertSee('"@type":"ContactPage"', false);
    tenancy()->end();

    // Drafts and unknown slugs are not found; categories and articles keep their URLs.
    $this->get(($this->url)('/secret-plans'))->assertNotFound();
    tenancy()->end();
    $this->get(($this->url)('/no-such-page'))->assertNotFound();
    tenancy()->end();
    $this->get(($this->url)('/crypto'))->assertOk()->assertSee('Crypto');
    tenancy()->end();
    $this->get(($this->url)('/feed'))->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
});

it('lists published pages in the sitemap and refreshes it when a page changes', function () {
    $page = $this->site->run(fn () => app(PageService::class)->create(['title' => 'Terms of use', 'slug' => 'terms', 'status' => PageStatus::Published]));
    $this->site->run(fn () => app(PageService::class)->create(['title' => 'Draft page', 'status' => PageStatus::Draft]));

    $this->get(($this->url)('/sitemap-main.xml'))
        ->assertOk()
        ->assertSee('<loc>http://finance.mediaverse.localhost/terms</loc>', false)
        ->assertDontSee('draft-page');
    tenancy()->end();

    // Cached sitemap is rebuilt after the page is left out of sitemaps.
    $this->site->run(fn () => app(PageService::class)->update($page, ['seo' => ['sitemap_exclude' => true]]));

    $this->get(($this->url)('/sitemap-main.xml'))->assertOk()->assertDontSee('/terms</loc>', false);
});

it('manages pages in the site dashboard', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    $this->get('http://admin.mediaverse.localhost/admin/pages')->assertNotFound(); // a site screen
    $this->get('http://admin.mediaverse.localhost/admin/site/finance/pages')->assertOk()->assertSee('No pages yet');
    $this->get('http://admin.mediaverse.localhost/admin/site/finance/pages/create')->assertOk();
    $this->get('http://admin.mediaverse.localhost/admin/site/finance/navigation')->assertOk()->assertSee('Header menu')->assertSee('Footer menu');
    tenancy()->end();

    $this->openSiteDashboard($this->site);

    Livewire::test(CreatePage::class)
        ->fillForm([
            'title' => 'About us',
            'slug' => 'about',
            'body' => '<p>Who we are.</p>',
            'status' => PageStatus::Published->value,
            'template' => PageTemplate::Default->value,
            'seo' => ['meta_description' => 'Who we are.'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = Page::with('seo')->sole();
    expect($page->slug)->toBe('about')->and($page->isLive())->toBeTrue()->and($page->seo->meta_description)->toBe('Who we are.');

    // A category slug is refused and shown on the slug field.
    Livewire::test(CreatePage::class)
        ->fillForm(['title' => 'Markets', 'slug' => 'markets', 'status' => PageStatus::Draft->value, 'template' => PageTemplate::Default->value])
        ->call('create')
        ->assertHasFormErrors(['slug']);

    Livewire::test(EditPage::class, ['record' => $page->getKey()])
        ->assertSchemaStateSet(['seo.meta_description' => 'Who we are.'])
        ->fillForm(['title' => 'About the newsroom'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Page::count())->toBe(1)->and($page->fresh()->title)->toBe('About the newsroom');
});
