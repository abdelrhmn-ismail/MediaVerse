<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Forms\Components\Repeater;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Articles\Models\Category;
use Modules\Core\Enums\SiteNiche;
use Modules\Pages\Enums\MenuItemType;
use Modules\Pages\Enums\MenuLocation;
use Modules\Pages\Enums\PageStatus;
use Modules\Pages\Filament\Pages\Navigation;
use Modules\Pages\Models\MenuItem;
use Modules\Pages\Models\Page;
use Modules\Pages\Services\DemoPagesService;
use Modules\Pages\Services\MenuService;
use Modules\Pages\Services\PageService;

/** Phase 11 step 5: header and footer menus per site, rendered by every theme. */
beforeEach(function () {
    $this->withoutVite();
    $this->finance = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);
});

/** The header <nav id="site-menu"> and the <footer> of a page. */
function menuParts(string $html): array
{
    preg_match('#<nav id="site-menu".*?</nav>#s', $html, $nav);
    preg_match('#<footer.*?</footer>#s', $html, $footer);

    return [$nav[0] ?? '', $footer[0] ?? ''];
}

it('shows the main categories while a site has no menus', function () {
    $html = $this->get('http://finance.mediaverse.localhost/')->assertOk()->getContent();
    [$nav, $footer] = menuParts($html);

    expect($nav)->toContain('href="/crypto"')->toContain('href="/crypto/bitcoin"')->toContain('>Markets<')
        ->and($footer)->toContain('href="/crypto"')->not->toContain('href="/crypto/bitcoin"');
});

it('renders the saved menus in the header and footer of every theme', function () {
    $gaming = $this->createSite('gaming', ['niche' => SiteNiche::Gaming, 'theme' => 'gaming']);
    $news = $this->createSite('news', ['niche' => SiteNiche::GeneralNews, 'theme' => 'news']);

    foreach ([$this->finance, $gaming, $news] as $site) {
        $site->run(function () {
            $root = Category::whereNull('parent_id')->orderBy('sort_order')->firstOrFail();
            $child = $root->children()->firstOrFail();
            $about = app(PageService::class)->create(['title' => 'About us', 'slug' => 'about', 'status' => PageStatus::Published]);
            $draft = app(PageService::class)->create(['title' => 'Careers', 'status' => PageStatus::Draft]);

            app(MenuService::class)->saveAll([
                'header' => [
                    ['type' => 'category', 'category_id' => $root->id, 'label' => 'Top stories', 'children' => [
                        ['type' => 'category', 'category_id' => $child->id],
                    ]],
                    ['type' => 'url', 'url' => 'https://shop.example.com', 'label' => 'Shop', 'open_in_new_tab' => true],
                    ['type' => 'url', 'url' => '/hidden', 'label' => 'Hidden link', 'is_active' => false],
                ],
                'footer' => [
                    ['type' => 'page', 'page_id' => $about->id],
                    ['type' => 'page', 'page_id' => $draft->id], // not live: left out
                ],
            ]);
        });

        $html = $this->get("http://{$site->id}.mediaverse.localhost/")->assertOk()->getContent();
        tenancy()->end();
        [$nav, $footer] = menuParts($html);
        $paths = $site->run(fn () => Category::whereNull('parent_id')->orderBy('sort_order')->firstOrFail()->children()->firstOrFail()->path());

        expect($nav)->toContain('>Top stories<')
            ->toContain('href="/'.$paths.'"')
            ->toMatch('#href="https://shop\.example\.com"\s+target="_blank" rel="noopener"#')
            ->not->toContain('Hidden link')
            ->and($footer)->toContain('href="/about"')->toContain('>About us<')->not->toContain('Careers');
    }
});

it('checks menu links before saving and refreshes the cached menus', function () {
    tenancy()->initialize($this->finance);
    $menus = app(MenuService::class);

    expect(fn () => $menus->save(MenuLocation::Header, [['type' => 'url', 'url' => 'javascript:alert(1)', 'label' => 'Bad']]))->toThrow(ValidationException::class)
        ->and(fn () => $menus->save(MenuLocation::Header, [['type' => 'url', 'url' => '/deals']]))->toThrow(ValidationException::class) // no label
        ->and(fn () => $menus->save(MenuLocation::Header, [['type' => 'page', 'page_id' => 999]]))->toThrow(ValidationException::class)
        ->and(fn () => $menus->save(MenuLocation::Footer, [['type' => 'url', 'url' => '/a', 'label' => 'A', 'children' => [['type' => 'url', 'url' => '/b', 'label' => 'B']]]]))->toThrow(ValidationException::class)
        ->and(MenuItem::count())->toBe(0);

    // One wrong menu leaves the other untouched too.
    expect(fn () => $menus->saveAll([
        'header' => [['type' => 'url', 'url' => '/deals', 'label' => 'Deals']],
        'footer' => [['type' => 'category', 'category_id' => 999]],
    ]))->toThrow(ValidationException::class)->and(MenuItem::count())->toBe(0);

    expect($menus->header()[0]->label)->toBe('Markets'); // fallback, now cached

    $menus->save(MenuLocation::Header, [['type' => 'url', 'url' => '/deals', 'label' => 'Deals']]);
    expect(array_map(fn ($link) => $link->label, $menus->header()))->toBe(['Deals'])
        ->and($menus->footer()[0]->label)->toBe('Markets'); // footer still has no links

    // Every link hidden: the menu is empty (no fallback), as the editor asked.
    $menus->save(MenuLocation::Header, [['type' => 'url', 'url' => '/deals', 'label' => 'Deals', 'is_active' => false]]);
    expect($menus->header())->toBe([]);
});

it('edits both menus on the Navigation screen', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $this->openSiteDashboard($this->finance);
    $crypto = Category::where('slug', 'crypto')->firstOrFail();
    $bitcoin = Category::where('slug', 'bitcoin')->firstOrFail();
    $about = app(PageService::class)->create(['title' => 'About us', 'slug' => 'about', 'status' => PageStatus::Published]);

    $undoRepeaterFake = Repeater::fake();

    Livewire::test(Navigation::class)
        ->fillForm([
            'header' => [
                ['type' => 'category', 'category_id' => $crypto->id, 'label' => null, 'open_in_new_tab' => false, 'is_active' => true, 'children' => [
                    ['type' => 'category', 'category_id' => $bitcoin->id, 'label' => 'BTC', 'open_in_new_tab' => false, 'is_active' => true],
                ]],
            ],
            'footer' => [
                ['type' => 'page', 'page_id' => $about->id, 'label' => null, 'open_in_new_tab' => false, 'is_active' => true],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('Menus saved');

    $undoRepeaterFake();

    $header = MenuItem::where('location', 'header')->whereNull('parent_id')->with('children')->sole();
    expect($header->type)->toBe(MenuItemType::Category)->and($header->target_id)->toBe($crypto->id)
        ->and($header->children->sole()->label)->toBe('BTC')
        ->and(MenuItem::where('location', 'footer')->sole()->target_id)->toBe($about->id);

    $menus = app(MenuService::class);
    expect($menus->header()[0]->url)->toBe('/crypto')
        ->and($menus->header()[0]->children[0]->url)->toBe('/crypto/bitcoin')
        ->and($menus->footer()[0]->label)->toBe('About us');
});

it('creates demo pages and menus for a site', function () {
    tenancy()->initialize($this->finance);

    expect(app(DemoPagesService::class)->generate('Finance'))->toBe(4)
        ->and(app(DemoPagesService::class)->generate('Finance'))->toBe(0) // only on a site without pages
        ->and(Page::orderBy('id')->pluck('slug')->all())->toBe(['about', 'contact', 'privacy-policy', 'terms']);

    $menus = app(MenuService::class);
    expect(array_map(fn ($link) => $link->url, $menus->footer()))->toBe(['/about', '/contact', '/privacy-policy', '/terms'])
        ->and($menus->header()[0]->hasChildren())->toBeTrue()
        ->and(MenuItem::where('location', 'header')->count())->toBeGreaterThan(5);
});
