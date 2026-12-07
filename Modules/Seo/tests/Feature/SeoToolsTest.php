<?php

declare(strict_types=1);

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Articles\Services\CategoryService;
use Modules\Articles\Services\TagService;
use Modules\Authors\Services\AuthorService;
use Modules\Core\Enums\SiteNiche;
use Modules\Seo\Filament\Pages\IndexingSettings;
use Modules\Seo\Filament\Pages\RobotsSettings;
use Modules\Seo\Filament\Pages\SeoOverview;
use Modules\Seo\Filament\Resources\NotFoundLogs\Pages\ListNotFoundLogs;
use Modules\Seo\Filament\Resources\Redirects\Pages\ListRedirects;
use Modules\Seo\Models\IndexNowSubmission;
use Modules\Seo\Models\NotFoundLog;
use Modules\Seo\Models\Redirect;
use Modules\Seo\Services\IndexNowService;
use Modules\Seo\Services\NotFoundService;
use Modules\Seo\Services\RedirectService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 11: SEO tools per site (redirects, 404 monitor, robots.txt, IndexNow, index rules, image SEO) and the SEO overview. */
beforeEach(function () {
    $this->withoutVite();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);
    $this->url = fn (string $path): string => 'http://finance.mediaverse.localhost'.$path;
});

function seoToolsArticle(string $title, array $extra = []): Article
{
    return app(ArticleService::class)->create(array_merge([
        'title' => $title,
        'body' => '<p>Body text.</p>',
        'category_id' => Category::where('slug', 'bitcoin')->value('id'),
        'status' => ArticleStatus::Published,
    ], $extra));
}

/** @return array<string, string> from_path => to_path */
function redirectMap(): array
{
    return Redirect::query()->orderBy('from_path')->pluck('to_path', 'from_path')->all();
}

it('serves redirects for missing URLs, counts hits and answers 410 for removed pages', function () {
    $this->site->run(function () {
        $redirects = app(RedirectService::class);
        $redirects->create(['from_path' => '/old-page/', 'to_path' => '/crypto', 'status_code' => 301]);
        $redirects->create(['from_path' => 'http://finance.mediaverse.localhost/promo?x=1', 'to_path' => 'https://example.com/offer', 'status_code' => 302]);
        $redirects->create(['from_path' => '/removed-story', 'status_code' => 410]);
    });

    $response = $this->get(($this->url)('/old-page?utm_source=news'))->assertStatus(301);
    expect($response->headers->get('Location'))->toBe(($this->url)('/crypto?utm_source=news'));

    $this->get(($this->url)('/Old-Page/'))->assertStatus(301);
    $this->get(($this->url)('/promo'))->assertStatus(302)->assertHeader('Location', 'https://example.com/offer');
    $this->get(($this->url)('/removed-story'))->assertStatus(410)->assertSee('This page has been removed');

    // A live page always wins: redirects are only used for URLs that do not exist.
    $this->get(($this->url)('/crypto'))->assertOk();

    $this->site->run(function () {
        $redirect = Redirect::where('from_path', '/old-page')->firstOrFail();

        expect($redirect->hits)->toBe(2)
            ->and($redirect->last_hit_at)->not->toBeNull()
            ->and($redirect->is_automatic)->toBeFalse()
            ->and(Redirect::where('from_path', '/removed-story')->value('hits'))->toBe(1)
            ->and(NotFoundLog::count())->toBe(0);
    });
});

it('records missing URLs in the 404 monitor, skips bot probes and turns a URL into a redirect', function () {
    $this->get(($this->url)('/crypto/bitcoin/no-such-story'), ['referer' => 'https://www.google.com/'])->assertNotFound();
    $this->get(($this->url)('/crypto/bitcoin/no-such-story'))->assertNotFound();
    $this->get(($this->url)('/2019/05/old-post.html'))->assertNotFound()->assertSee('Page not found'); // no route matches it
    $this->get(($this->url)('/wp-login.php'))->assertNotFound();
    $this->get(($this->url)('/.env'))->assertNotFound();
    $this->get(($this->url)('/assets/missing.js'))->assertNotFound();

    // The admin domain has no site: still a plain 404.
    $this->get('http://admin.mediaverse.localhost/no-such-page.html')->assertNotFound();

    $this->site->run(function () {
        expect(NotFoundLog::orderBy('path')->pluck('path')->all())->toBe(['/2019/05/old-post.html', '/crypto/bitcoin/no-such-story']);

        $log = NotFoundLog::where('path', '/crypto/bitcoin/no-such-story')->firstOrFail();
        expect($log->hits)->toBe(2)->and($log->referrer)->toBeNull(); // referrer of the last hit

        app(NotFoundService::class)->redirect($log, ['to_path' => '/crypto/bitcoin', 'status_code' => 301]);
        expect(NotFoundLog::where('path', $log->path)->exists())->toBeFalse();
    });

    $response = $this->get(($this->url)('/crypto/bitcoin/no-such-story'))->assertStatus(301);
    expect($response->headers->get('Location'))->toBe(($this->url)('/crypto/bitcoin'));

    // Rows not requested for 90 days are pruned.
    $this->site->run(fn () => NotFoundLog::query()->update(['last_hit_at' => now()->subDays(91)]));
    $this->artisan('seo:prune')->assertSuccessful();
    $this->site->run(fn () => expect(NotFoundLog::count())->toBe(0));
});

it('adds a 301 when an article or category URL changes, without chains or loops', function () {
    $this->site->run(function () {
        $articles = app(ArticleService::class);
        $article = seoToolsArticle('BTC tops 100K');

        $articles->update($article, ['slug' => 'btc-breaks-100k']);
        $articles->update($article->fresh(), ['slug' => 'btc-record']);

        // Both old URLs go straight to the newest one.
        expect(redirectMap())->toBe([
            '/crypto/bitcoin/btc-breaks-100k' => '/crypto/bitcoin/btc-record',
            '/crypto/bitcoin/btc-tops-100k' => '/crypto/bitcoin/btc-record',
        ])->and(Redirect::query()->first()->is_automatic)->toBeTrue();

        // Back to the first slug: nothing redirects away from the live URL, no loop.
        $articles->update($article->fresh(), ['slug' => 'btc-tops-100k']);
        expect(redirectMap())->toBe([
            '/crypto/bitcoin/btc-breaks-100k' => '/crypto/bitcoin/btc-tops-100k',
            '/crypto/bitcoin/btc-record' => '/crypto/bitcoin/btc-tops-100k',
        ]);

        // Drafts were never public: no redirect.
        $draft = seoToolsArticle('Draft story', ['status' => ArticleStatus::Draft]);
        $articles->update($draft, ['slug' => 'draft-story-renamed']);
        expect(Redirect::count())->toBe(2);

        // A category slug change: the category and its sub-categories; older redirects follow along.
        app(CategoryService::class)->update(Category::where('slug', 'crypto')->firstOrFail(), ['slug' => 'cryptocurrency']);
        $map = redirectMap();

        expect($map['/crypto'])->toBe('/cryptocurrency')
            ->and($map['/crypto/bitcoin'])->toBe('/cryptocurrency/bitcoin')
            ->and($map['/crypto/bitcoin/btc-record'])->toBe('/cryptocurrency/bitcoin/btc-tops-100k');
    });

    $old = $this->get(($this->url)('/crypto'))->assertStatus(301);
    expect($old->headers->get('Location'))->toBe(($this->url)('/cryptocurrency'));

    $chain = $this->get(($this->url)('/crypto/bitcoin/btc-record'))->assertStatus(301);
    expect($chain->headers->get('Location'))->toBe(($this->url)('/cryptocurrency/bitcoin/btc-tops-100k'));
    $this->get(($this->url)('/cryptocurrency/bitcoin/btc-tops-100k'))->assertOk();

    // Redirects added by hand: loops are refused, chains are flattened.
    $this->site->run(function () {
        $redirects = app(RedirectService::class);
        $redirects->create(['from_path' => '/a', 'to_path' => '/b']);

        expect(fn () => $redirects->create(['from_path' => '/b', 'to_path' => '/a']))->toThrow(ValidationException::class)
            ->and(fn () => $redirects->create(['from_path' => '/c', 'to_path' => '/c/']))->toThrow(ValidationException::class)
            ->and(fn () => $redirects->create(['from_path' => '/a', 'to_path' => '/d']))->toThrow(ValidationException::class);

        $redirects->create(['from_path' => '/x', 'to_path' => '/a']);
        expect(Redirect::where('from_path', '/x')->value('to_path'))->toBe('/b');

        $redirects->create(['from_path' => '/b', 'to_path' => '/final']);
        expect(Redirect::where('from_path', '/a')->value('to_path'))->toBe('/final')
            ->and(Redirect::where('from_path', '/x')->value('to_path'))->toBe('/final');
    });
});

it('writes robots.txt with AI crawlers blocked and custom rules, and serves the IndexNow key file', function () {
    $key = $this->site->run(function (): string {
        app(SiteSettingsService::class)->save(['robots' => ['block_ai_crawlers' => true, 'extra_rules' => "User-agent: BadBot\r\nDisallow: /\r\n"]]);

        return app(IndexNowService::class)->key();
    });

    $robots = $this->get(($this->url)('/robots.txt'))->assertOk()->getContent();

    expect($robots)
        ->toStartWith("User-agent: *\nAllow: /\n")   // search engines keep full access
        ->toContain("User-agent: GPTBot\n")
        ->toContain("User-agent: ClaudeBot\n")
        ->toContain("User-agent: Google-Extended\n")
        ->toContain("User-agent: CCBot\n")
        ->toContain("User-agent: BadBot\nDisallow: /\n")
        ->toContain('Sitemap: '.($this->url)('/sitemap.xml'));

    expect($this->get(($this->url)("/{$key}.txt"))->assertOk()->getContent())->toBe($key);
    $this->get(($this->url)('/'.str_repeat('a', 32).'.txt'))->assertNotFound();
});

it('pings IndexNow when an article is published, and never when the site may not be indexed', function () {
    Http::fake(['api.indexnow.org/*' => Http::response('', 200)]);

    $this->site->run(function () {
        $settings = app(SiteSettingsService::class);
        $articles = app(ArticleService::class);
        $indexNow = app(IndexNowService::class);

        seoToolsArticle('Off by default');
        Http::assertNothingSent();

        $settings->save(['indexing' => ['indexnow_enabled' => true]]);

        $draft = seoToolsArticle('Gold rally', ['status' => ArticleStatus::Draft]);
        Http::assertNothingSent();

        $articles->publish($draft);

        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.indexnow.org/indexnow'
            && $request['host'] === 'finance.mediaverse.localhost'
            && $request['key'] === $indexNow->key()
            && $request['keyLocation'] === tenant()->url($indexNow->key().'.txt')
            && $request['urlList'] === [tenant()->url('crypto/bitcoin/gold-rally')]);

        expect(IndexNowSubmission::count())->toBe(1)
            ->and($indexNow->lastSubmission()->isSuccessful())->toBeTrue();

        // A noindex article is not sent.
        seoToolsArticle('Hidden story', ['seo' => ['robots_index' => false]]);
        Http::assertSentCount(1);

        expect($indexNow->submitSitemapUrls())->toBeGreaterThan(2);
        Http::assertSentCount(2);

        // Indexing off in the SEO settings: never pinged.
        $settings->save(['seo' => ['index' => false] + $settings->get('seo')]);
        seoToolsArticle('Never pinged');
        expect($indexNow->submitSitemapUrls())->toBe(0);
        Http::assertSentCount(2);
    });
});

it('applies the index rules to tag, author, search and paginated pages', function () {
    $this->site->run(function () {
        $tag = app(TagService::class)->create(['name' => 'Halving']);
        $author = app(AuthorService::class)->create(['name' => 'Jane Doe']);
        seoToolsArticle('Halving is near', ['tags' => [$tag->id], 'author_id' => $author->id]);
    });

    $robots = function (string $path): ?string {
        preg_match('#<meta name="robots" content="([^"]+)"#', $this->get(($this->url)($path))->assertOk()->getContent(), $match);

        return $match[1] ?? null;
    };

    expect($robots('/tag/halving'))->toStartWith('noindex, follow')   // 1 article, fewer than 3
        ->and($robots('/author/jane-doe'))->toStartWith('index, follow')
        ->and($robots('/search?q=halving'))->toStartWith('noindex, follow')
        ->and($robots('/crypto?page=2'))->toStartWith('index, follow');

    $this->site->run(fn () => app(SiteSettingsService::class)->save(['indexing' => ['noindex_tags_below' => 0, 'noindex_authors' => true, 'noindex_paginated' => true]]));

    expect($robots('/tag/halving'))->toStartWith('index, follow')
        ->and($robots('/author/jane-doe'))->toStartWith('noindex, follow')
        ->and($robots('/crypto?page=2'))->toStartWith('noindex, follow')
        ->and($robots('/crypto'))->toStartWith('index, follow');

    expect($this->get(($this->url)('/sitemap-main.xml'))->assertOk()->getContent())->not->toContain('/author/jane-doe');
});

it('needs alt text for the featured image to publish, and loads the top image first', function () {
    $this->site->run(function () {
        $articles = app(ArticleService::class);
        $data = ['title' => 'Coins on a table', 'featured_image' => 'sites/finance/articles/coins.webp'];

        expect(fn () => seoToolsArticle('Coins on a table', $data))->toThrow(ValidationException::class);

        $draft = seoToolsArticle('Coins on a table', $data + ['status' => ArticleStatus::Draft]); // drafts may wait
        expect(fn () => $articles->publish($draft))->toThrow(ValidationException::class);

        $articles->update($draft, ['featured_image_alt' => 'Bitcoin coins on a wooden table', 'status' => ArticleStatus::Published]);
        expect($draft->fresh()->isLive())->toBeTrue();
    });

    expect($this->get(($this->url)('/crypto/bitcoin/coins-on-a-table'))->assertOk()->getContent())
        ->toMatch('#<img[^>]+alt="Bitcoin coins on a wooden table"[^>]+loading="eager"[^>]+fetchpriority="high"#');
});

it('opens the SEO tools of a site and the SEO overview of all sites', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $this->site->run(fn () => app(NotFoundService::class)->record('/old-story'));

    $this->openSiteDashboard($this->site);

    Livewire::test(ListRedirects::class)
        ->assertOk()
        ->callAction('create', ['from_path' => '/old-promo', 'status_code' => 301, 'to_path' => '/crypto'])
        ->assertHasNoActionErrors();
    expect(Redirect::where('from_path', '/old-promo')->value('to_path'))->toBe('/crypto');

    $log = NotFoundLog::where('path', '/old-story')->firstOrFail();

    Livewire::test(ListNotFoundLogs::class)
        ->assertOk()
        ->assertCanSeeTableRecords([$log])
        ->callAction(TestAction::make('redirect')->table($log), ['status_code' => 301, 'to_path' => '/crypto/bitcoin'])
        ->assertHasNoActionErrors()
        ->assertCanNotSeeTableRecords([$log]);
    expect(Redirect::where('from_path', '/old-story')->value('to_path'))->toBe('/crypto/bitcoin');

    Livewire::test(RobotsSettings::class)
        ->assertOk()
        ->fillForm(['robots' => ['block_ai_crawlers' => true, 'extra_rules' => null]])
        ->assertSee('User-agent: GPTBot')
        ->call('save')
        ->assertHasNoFormErrors();
    expect(app(SiteSettingsService::class)->get('robots.block_ai_crawlers'))->toBeTrue();

    Livewire::test(IndexingSettings::class)
        ->assertOk()
        ->assertSee(app(IndexNowService::class)->key())
        ->fillForm(['indexing' => ['noindex_tags_below' => 2, 'noindex_authors' => true, 'noindex_paginated' => false, 'indexnow_enabled' => true]])
        ->call('save')
        ->assertHasNoFormErrors();
    expect(app(SiteSettingsService::class)->get('indexing.noindex_tags_below'))->toEqual(2)
        ->and(app(IndexNowService::class)->isEnabled())->toBeTrue();

    $this->openPlatformAdmin();

    Livewire::test(SeoOverview::class)
        ->assertOk()
        ->assertSee('Finance')
        ->assertSee('Indexed');
});
