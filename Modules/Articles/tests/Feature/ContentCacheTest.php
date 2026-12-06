<?php

declare(strict_types=1);

use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;

/** Phase 9: the home page is cached per site and rebuilt when content is saved. */
beforeEach(function () {
    $this->withoutVite();
    $this->finance = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);
    $this->gaming = $this->createSite('gaming', ['niche' => SiteNiche::Gaming, 'theme' => 'gaming']);

    $write = function ($site, string $slug, string $title): Article {
        tenancy()->initialize($site);
        $article = app(ArticleService::class)->create([
            'title' => $title,
            'excerpt' => 'Excerpt.',
            'body' => '<p>Body.</p>',
            'category_id' => Category::where('slug', $slug)->firstOrFail()->id,
            'status' => ArticleStatus::Published,
            'is_featured' => true,
        ]);
        tenancy()->end();

        return $article;
    };

    $this->article = $write($this->finance, 'bitcoin', 'Bitcoin tops 100K');
    $write($this->gaming, 'reviews', 'A stunning sequel');
});

it('caches the home page per site and rebuilds it when an article is saved', function () {
    $this->get('http://finance.mediaverse.localhost/')->assertOk()->assertSee('Bitcoin tops 100K')->assertDontSee('A stunning sequel');
    $this->get('http://gaming.mediaverse.localhost/')->assertOk()->assertSee('A stunning sequel')->assertDontSee('Bitcoin tops 100K');

    tenancy()->initialize($this->finance);
    $second = app(ArticleService::class)->create([
        'title' => 'Gold hits a record',
        'body' => '<p>Body.</p>',
        'category_id' => $this->article->category_id,
        'status' => ArticleStatus::Draft,
    ]);
    tenancy()->end();
    $this->get('http://finance.mediaverse.localhost/')->assertDontSee('Gold hits a record'); // cached again, without the draft

    // Published behind the model events' back: the cached page does not know it yet...
    tenancy()->initialize($this->finance);
    Article::withoutEvents(fn () => $second->forceFill(['status' => ArticleStatus::Published, 'published_at' => now()->subMinute()])->save());
    tenancy()->end();
    $this->get('http://finance.mediaverse.localhost/')->assertDontSee('Gold hits a record');

    // ...saving through the service rebuilds it.
    tenancy()->initialize($this->finance);
    app(ArticleService::class)->update($second->fresh(), ['excerpt' => 'Now with an excerpt.']);
    tenancy()->end();

    $this->get('http://finance.mediaverse.localhost/')->assertOk()->assertSee('Gold hits a record')->assertSee('Bitcoin tops 100K');
});

it('keeps the articles of a cached list in order and drops ones that are no longer live', function () {
    $this->get('http://finance.mediaverse.localhost/')->assertSee('Bitcoin tops 100K');

    // Unpublished without events: the cached id list still names it, but it is not shown.
    tenancy()->initialize($this->finance);
    Article::withoutEvents(fn () => $this->article->forceFill(['status' => ArticleStatus::Draft])->save());
    tenancy()->end();

    $this->get('http://finance.mediaverse.localhost/')->assertOk()->assertDontSee('Bitcoin tops 100K');
});
