<?php

declare(strict_types=1);

use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Core\Enums\SiteStatus;

/** Phase 8: sitemaps, news sitemap, RSS, robots.txt and JSON-LD on the public sites. */
beforeEach(function () {
    $this->withoutVite();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);

    tenancy()->initialize($this->site);
    $bitcoin = Category::where('slug', 'bitcoin')->firstOrFail();

    $write = fn (string $title, array $extra = []): Article => app(ArticleService::class)->create(array_merge([
        'title' => $title,
        'excerpt' => "About {$title}.",
        'body' => '<p>Body text.</p>',
        'category_id' => $bitcoin->id,
        'status' => ArticleStatus::Published,
    ], $extra));

    $write('Bitcoin tops 100K');
    $write('Last week in crypto', ['published_at' => now()->subDays(3)]);
    $write('Hidden from sitemaps', ['seo' => ['sitemap_exclude' => true]]);
    $this->draft = $write('Secret draft', ['status' => ArticleStatus::Draft]);
    tenancy()->end();

    $this->url = fn (string $path) => 'http://finance.mediaverse.localhost'.$path;
});

function seoXml(string $content): SimpleXMLElement
{
    $xml = simplexml_load_string($content);
    expect($xml)->toBeInstanceOf(SimpleXMLElement::class);

    return $xml;
}

it('lists only live content of the site in the sitemaps', function () {
    $index = $this->get(($this->url)('/sitemap.xml'))->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
    expect((string) seoXml($index->getContent())->sitemap[1]->loc)->toBe(($this->url)('/sitemap-articles-1.xml'));

    $articles = $this->get(($this->url)('/sitemap-articles-1.xml'))->assertOk()->getContent();
    seoXml($articles);
    expect($articles)
        ->toContain('/crypto/bitcoin/bitcoin-tops-100k')
        ->toContain('/crypto/bitcoin/last-week-in-crypto')
        ->not->toContain('hidden-from-sitemaps')
        ->not->toContain('secret-draft');

    $news = $this->get(($this->url)('/news-sitemap.xml'))->assertOk()->getContent();
    seoXml($news);
    expect($news)
        ->toContain('<news:title>Bitcoin tops 100K</news:title>')
        ->not->toContain('last-week-in-crypto')   // older than 48 hours
        ->not->toContain('secret-draft');

    $main = $this->get(($this->url)('/sitemap-main.xml'))->assertOk()->getContent();
    seoXml($main);
    expect($main)->toContain('<loc>'.($this->url)('/crypto/bitcoin').'</loc>');

    $this->get(($this->url)('/sitemap-articles-2.xml'))->assertNotFound();

    // Another site never lists this site's articles.
    $this->createSite('gaming', ['niche' => SiteNiche::Gaming, 'theme' => 'gaming']);
    expect($this->get('http://gaming.mediaverse.localhost/sitemap-articles-1.xml')->assertOk()->getContent())
        ->not->toContain('bitcoin-tops-100k');
});

it('serves RSS feeds and rebuilds them when an article is published', function () {
    $feed = $this->get(($this->url)('/feed'))->assertOk()->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8')->getContent();
    $rss = seoXml($feed);
    $titles = array_map('strval', $rss->xpath('/rss/channel/item/title'));
    expect($titles)->toContain('Bitcoin tops 100K', 'Last week in crypto', 'Hidden from sitemaps') // "leave out of sitemaps" does not hide from RSS
        ->and($titles)->not->toContain('Secret draft');

    seoXml($this->get(($this->url)('/feed/crypto'))->assertOk()->assertSee('Bitcoin tops 100K')->getContent());
    $this->get(($this->url)('/feed/no-such-category'))->assertNotFound();

    // The feed is cached; publishing must refresh it.
    tenancy()->initialize($this->site);
    app(ArticleService::class)->update($this->draft, ['status' => ArticleStatus::Published]);
    tenancy()->end();

    $this->get(($this->url)('/feed'))->assertOk()->assertSee('Secret draft');
});

it('prints structured data and feed links on the pages', function () {
    $article = $this->get(($this->url)('/crypto/bitcoin/bitcoin-tops-100k'))->assertOk()->getContent();

    preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $article, $match);
    $graph = json_decode($match[1] ?? '', true)['@graph'] ?? [];
    $types = array_column($graph, '@type');

    expect($types)->toContain('NewsArticle', 'BreadcrumbList', 'NewsMediaOrganization')
        ->and($graph[1]['headline'])->toBe('Bitcoin tops 100K')
        ->and(array_column($graph[2]['itemListElement'], 'name'))->toBe(['Home', 'Crypto', 'Bitcoin', 'Bitcoin tops 100K'])
        ->and($article)->toContain('type="application/rss+xml"');

    $this->get(($this->url)('/'))->assertOk()->assertSee('"@type":"WebSite"', false)->assertSee('"urlTemplate"', false);
});

it('blocks crawlers in robots.txt unless the site is live', function () {
    $this->get(($this->url)('/robots.txt'))
        ->assertOk()
        ->assertSee('Sitemap: '.($this->url)('/sitemap.xml'))
        ->assertSee('Disallow: /search');

    tenancy()->end();
    $this->site->update(['status' => SiteStatus::Draft]);

    $robots = $this->get(($this->url)('/robots.txt'))->assertOk()->getContent();
    expect($robots)->toBe("User-agent: *\nDisallow: /\n");
});
