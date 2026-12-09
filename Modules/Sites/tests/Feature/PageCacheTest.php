<?php

declare(strict_types=1);

use Modules\Analytics\Models\PageView;
use Modules\Articles\Models\Category;
use Modules\Core\Enums\SiteNiche;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 17 step 7: full-page cache for visitors, per site, with analytics still counting every view. */
beforeEach(function () {
    $this->withoutVite();
    config(['sites.page_cache.enabled' => true, 'analytics.dispatch' => 'sync']); // off in phpunit.xml for the other tests
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);
    $this->browser = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36'];
});

function cachedPageToken(string $html): ?string
{
    return preg_match('~name="_token" value="([^"]+)"~', $html, $m) ? $m[1] : null;
}

it('serves a page from the cache with the visitor\'s own form token and page view id', function () {
    $first = $this->get('http://finance.mediaverse.localhost/', $this->browser)->assertOk()->assertHeader('X-Page-Cache', 'miss');
    $second = $this->get('http://finance.mediaverse.localhost/', $this->browser)->assertOk()->assertHeader('X-Page-Cache', 'hit');

    preg_match('~name="mv-page-view" content="([^"]+)"~', $first->getContent(), $a);
    preg_match('~name="mv-page-view" content="([^"]+)"~', $second->getContent(), $b);

    expect($a[1] ?? null)->not->toBeNull()
        ->and($b[1] ?? null)->not->toBeNull()->not->toBe($a[1])
        ->and($second->getContent())->not->toContain('@@mv-');

    if (cachedPageToken($second->getContent()) !== null) {
        expect(cachedPageToken($second->getContent()))->not->toBe(cachedPageToken($first->getContent()));
    }

    // Both views are counted, for the right page.
    $this->site->run(fn () => expect(PageView::query()->where('path', '/')->count())->toBe(2));
});

it('counts cached views of a category for that category', function () {
    $category = $this->site->run(fn () => Category::whereNull('parent_id')->firstOrFail());
    $url = 'http://finance.mediaverse.localhost'.$category->url();

    $this->get($url, $this->browser)->assertHeader('X-Page-Cache', 'miss');
    $this->get($url.'?utm_source=newsletter', $this->browser)->assertHeader('X-Page-Cache', 'hit');

    $this->site->run(function () use ($category) {
        $views = PageView::query()->where('page_type', 'category')->get();

        expect($views)->toHaveCount(2)
            ->and($views->pluck('viewable_id')->unique()->all())->toBe([$category->id]);
    });
});

it('never caches searches, other query strings, missing pages or sites that switched it off', function () {
    $this->get('http://finance.mediaverse.localhost/search?q=bitcoin', $this->browser)->assertHeaderMissing('X-Page-Cache');
    $this->get('http://finance.mediaverse.localhost/?preview=1', $this->browser)->assertHeaderMissing('X-Page-Cache');
    $this->get('http://finance.mediaverse.localhost/no-such-page', $this->browser)->assertNotFound()->assertHeaderMissing('X-Page-Cache');
    $this->get('http://finance.mediaverse.localhost/?page=2', $this->browser)->assertHeader('X-Page-Cache', 'miss');

    $this->site->run(fn () => app(SiteSettingsService::class)->save(['performance' => ['page_cache' => false, 'page_cache_minutes' => 5]]));

    $this->get('http://finance.mediaverse.localhost/', $this->browser)->assertOk()->assertHeaderMissing('X-Page-Cache');
});

it('builds the pages again when content or settings change', function () {
    $this->get('http://finance.mediaverse.localhost/', $this->browser)->assertHeader('X-Page-Cache', 'miss');
    $this->get('http://finance.mediaverse.localhost/', $this->browser)->assertHeader('X-Page-Cache', 'hit');

    // Saving settings clears the site's cached pages (the header and footer show settings).
    $this->site->run(fn () => app(SiteSettingsService::class)->save(['branding' => ['tagline' => 'Markets, plainly']]));
    $this->get('http://finance.mediaverse.localhost/', $this->browser)->assertHeader('X-Page-Cache', 'miss');

    // So does saving a category (every content model flushes ContentCache).
    $this->site->run(fn () => Category::whereNull('parent_id')->firstOrFail()->update(['name' => 'Crypto news']));
    $this->get('http://finance.mediaverse.localhost/', $this->browser)->assertHeader('X-Page-Cache', 'miss');
});

it('keeps a page for visitors with a message waiting out of the cache', function () {
    $this->get('http://finance.mediaverse.localhost/newsletter', $this->browser)->assertHeader('X-Page-Cache', 'miss');

    // Right after signing up the visitor sees their own "subscribed" message: never cached, never served from cache.
    $this->withSession(['_flash.old' => ['newsletter'], 'newsletter' => 'subscribed'])
        ->get('http://finance.mediaverse.localhost/newsletter', $this->browser)
        ->assertHeaderMissing('X-Page-Cache');
});
