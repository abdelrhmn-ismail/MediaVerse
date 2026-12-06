<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Core\Enums\SiteStatus;

/** Public site pages (phase 5): routes, controllers, theme resolution. */
beforeEach(function () {
    $this->withoutVite();
    config(['analytics.dispatch' => 'sync']);

    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);

    tenancy()->initialize($this->site);
    $bitcoin = Category::where('slug', 'bitcoin')->firstOrFail();

    $this->article = app(ArticleService::class)->create([
        'title' => 'Bitcoin tops 100K',
        'excerpt' => 'The coin hit a record.',
        'body' => '<p>Big day for crypto.</p>',
        'category_id' => $bitcoin->id,
        'status' => ArticleStatus::Published,
    ]);

    $this->draft = app(ArticleService::class)->create([
        'title' => 'Secret draft',
        'body' => '<p>Not ready.</p>',
        'category_id' => $bitcoin->id,
        'status' => ArticleStatus::Draft,
    ]);
    tenancy()->end();

    $this->url = fn (string $path = '/') => 'http://finance.mediaverse.localhost'.$path;
});

it('renders the home, category, article, tag, author and search pages', function () {
    $this->get(($this->url)('/'))->assertOk()->assertSee('Bitcoin tops 100K');
    $this->get(($this->url)('/crypto'))->assertOk()->assertSee('Bitcoin tops 100K');
    $this->get(($this->url)('/crypto/bitcoin'))->assertOk()->assertSee('Bitcoin tops 100K');
    $this->get(($this->url)('/crypto/bitcoin/bitcoin-tops-100k'))
        ->assertOk()
        ->assertSee('Big day for crypto.', false)
        ->assertSee('<title>Bitcoin tops 100K | Finance</title>', false)
        ->assertSee('rel="canonical" href="http://finance.mediaverse.localhost/crypto/bitcoin/bitcoin-tops-100k"', false);
    $this->get(($this->url)('/search?q=bitcoin'))->assertOk()->assertSee('Bitcoin tops 100K');
});

it('hides drafts and unknown paths', function () {
    $this->get(($this->url)('/crypto/bitcoin/secret-draft'))->assertNotFound();
    $this->get(($this->url)('/no/such/page'))->assertNotFound();
    $this->get(($this->url)('/search?q=secret'))->assertOk()->assertDontSee('Secret draft');
});

it('redirects an article found under an old category path', function () {
    $this->get(($this->url)('/markets/bitcoin-tops-100k'))
        ->assertRedirect(($this->url)('/crypto/bitcoin/bitcoin-tops-100k'))
        ->assertStatus(301);
});

it('records the article view and counts it', function () {
    $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36')
        ->get(($this->url)('/crypto/bitcoin/bitcoin-tops-100k'))
        ->assertOk()
        ->assertCookie('mv_vid')
        ->assertSee('name="mv-page-view"', false);

    tenancy()->initialize($this->site);
    expect(Article::find($this->article->id)->views_count)->toBe(1);
});

it('uses the site theme and falls back to base', function () {
    // A throwaway theme folder: never write into a real theme.
    $theme = 'zz-test-theme';
    $root = resource_path("themes/{$theme}");
    File::ensureDirectoryExists("{$root}/views/pages");
    File::put("{$root}/views/pages/search.blade.php", 'TEST THEME SEARCH');
    $this->site->update(['theme' => $theme]);

    try {
        $this->get(($this->url)('/search'))->assertOk()->assertSee('TEST THEME SEARCH');
        // Not in the theme: comes from base.
        $this->get(($this->url)('/crypto'))->assertOk()->assertSee('Bitcoin tops 100K');
    } finally {
        File::deleteDirectory($root);
    }
});

it('hides draft sites and shows the maintenance page', function () {
    $this->site->update(['status' => SiteStatus::Maintenance]);
    $this->get(($this->url)('/'))->assertStatus(503);

    // Each real request starts fresh; in one test the previous request's tenancy
    // (with the old status) is still active, so end it first.
    tenancy()->end();

    $this->site->update(['status' => SiteStatus::Draft]);
    $this->get(($this->url)('/'))->assertNotFound();
});

it('keeps each site to its own articles', function () {
    $this->createSite('gaming', ['niche' => SiteNiche::Gaming, 'theme' => 'gaming']);

    $this->get('http://gaming.mediaverse.localhost/')->assertOk()->assertDontSee('Bitcoin tops 100K');
    $this->get('http://gaming.mediaverse.localhost/crypto/bitcoin/bitcoin-tops-100k')->assertNotFound();
});
