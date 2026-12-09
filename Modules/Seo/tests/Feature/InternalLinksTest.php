<?php

declare(strict_types=1);

use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Seo\Services\InternalLinkService;
use Modules\Seo\Services\TopicService;

/** Phase 17 step 6: internal links, orphan report and topic pages. */

function liveArticle(string $title, string $body = '<p>Text.</p>', ?string $at = null): Article
{
    return app(ArticleService::class)->create([
        'title' => $title,
        'body' => $body,
        'status' => ArticleStatus::Published,
        'published_at' => $at ?? now()->subHour(),
        'category_id' => Category::query()->value('id'),
    ]);
}

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);
});

it('records links and gives a new article links from related older ones', function () {
    $old = liveArticle('Bitcoin price hits record high', '<p>Old.</p><h2>Sources</h2><ul><li>x</li></ul>', now()->subDays(2)->toDateTimeString());
    $other = liveArticle('Gold price slips', '<p>Gold.</p>', now()->subDays(3)->toDateTimeString());

    $new = liveArticle('Bitcoin price record fades', '<p>See <a href="'.$other->url().'">gold</a>.</p>');

    $old->refresh();
    expect($old->body)->toContain('Read also:')->toContain('href="'.$new->url().'"')
        // Before the sources list.
        ->and(strpos($old->body, 'Read also:'))->toBeLessThan(strpos($old->body, '<h2>Sources</h2>'));

    // The new article's own link is recorded; the old one now links to the new one.
    $summary = app(InternalLinkService::class)->summary();
    expect($summary['linked'])->toBe(2)
        ->and($summary['orphans'])->toBe(1);
});

it('does not add the same line twice and stops at three', function () {
    $old = liveArticle('Fed rates decision explained', '<p>Old.</p>', now()->subDays(5)->toDateTimeString());

    foreach (['Fed rates decision today', 'Fed rates decision reaction', 'Fed rates decision markets', 'Fed rates decision dollar'] as $i => $title) {
        liveArticle($title, '<p>New.</p>', now()->subDays(4 - $i)->toDateTimeString());
    }

    expect(substr_count($old->refresh()->body, 'Read also:'))->toBe(InternalLinkService::MAX_READ_ALSO);
});

it('reads only the site\'s own article links', function () {
    $slugs = app(InternalLinkService::class)->linkedSlugs('<a href="/markets/a-b">1</a><a href="https://elsewhere.test/c">2</a><a href="/topic/x">3</a><a href="/tag/y">4</a>');

    expect($slugs)->toBe(['a-b']);
});

it('serves topic pages, kept out of search results until they have enough articles', function () {
    $topics = app(TopicService::class);
    $topic = $topics->create(['name' => 'Bitcoin', 'terms' => ['Bitcoin', 'BTC'], 'is_active' => true]);

    liveArticle('Bitcoin climbs again');
    liveArticle('Ethereum and BTC rally');
    liveArticle('Bitcoiners meet');   // not a whole word

    expect($topics->articleCount($topic))->toBe(2)
        ->and($topics->isIndexable($topic))->toBeFalse();

    $this->get('http://finance.mediaverse.localhost/topic/bitcoin')
        ->assertOk()
        ->assertSee('Bitcoin climbs again')
        ->assertDontSee('Bitcoiners meet')
        ->assertSee('noindex', false);

    $this->get('http://finance.mediaverse.localhost/topic/unknown')->assertNotFound();
});

it('links a new article to its topic page and suggests topics from tags', function () {
    app(TopicService::class)->create(['name' => 'Bitcoin', 'is_active' => true]);

    $article = liveArticle('Bitcoin falls below support');

    expect($article->refresh()->body)->toContain('More on:')->toContain('href="/topic/bitcoin"');
    expect(app(TopicService::class)->suggest())->toBe(0);
});
