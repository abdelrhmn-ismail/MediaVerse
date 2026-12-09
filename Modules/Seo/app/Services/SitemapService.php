<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Authors\Repositories\Contracts\AuthorRepositoryInterface;
use Modules\Seo\Models\SeoMeta;
use Modules\Core\Support\ContentCache;
use Modules\Pages\Repositories\Contracts\PageRepositoryInterface;
use Modules\Seo\Support\Xml;
use Modules\Sites\Services\SiteSettingsService;

/**
 * The site's XML sitemaps:
 * - sitemap.xml: index of the files below
 * - sitemap-main.xml: home, categories, static pages, authors
 * - sitemap-articles-{n}.xml: live articles, PER_FILE per file, newest first
 * - news-sitemap.xml: Google News sitemap (articles of the last NEWS_HOURS hours)
 *
 * Only live content that is not left out of sitemaps and not noindex. Built once and cached.
 */
class SitemapService
{
    public const PER_FILE = 1000;

    public const NEWS_HOURS = 48;

    /** Google News reads at most 1000 URLs per news sitemap. */
    public const NEWS_LIMIT = 1000;

    protected const SITEMAP_NS = 'http://www.sitemaps.org/schemas/sitemap/0.9';

    public function __construct(
        protected ArticleRepositoryInterface $articles,
        protected CategoryRepositoryInterface $categories,
        protected AuthorRepositoryInterface $authors,
        protected PageRepositoryInterface $pages,
        protected SiteSettingsService $settings,
    ) {
    }

    public function index(): string
    {
        return ContentCache::remember('sitemap_index', function (): string {
            $lastmod = $this->date($this->articles->lastLiveChange());

            $files = [['sitemap', ['loc' => url('/sitemap-main.xml'), 'lastmod' => $lastmod]]];

            foreach (range(1, max(1, $this->articlePages())) as $page) {
                $files[] = ['sitemap', ['loc' => url("/sitemap-articles-{$page}.xml"), 'lastmod' => $lastmod]];
            }

            return Xml::document('sitemapindex', ['xmlns' => self::SITEMAP_NS], $files);
        });
    }

    public function main(): string
    {
        return ContentCache::remember('sitemap_main', function (): string {
            $urls = [['url', ['loc' => url('/'), 'lastmod' => $this->date($this->articles->lastLiveChange()), 'changefreq' => 'hourly', 'priority' => '1.0']]];

            foreach ($this->categories->allActive() as $category) {
                if ($this->listable($category)) {
                    $urls[] = ['url', $this->entry(url($category->url()), $category->updated_at, $category->seo, 'daily', '0.8')];
                }
            }

            foreach ($this->pages->liveForSitemap() as $page) {
                if ($this->listable($page)) {
                    $urls[] = ['url', $this->entry(url($page->url()), $page->updated_at, $page->seo, 'monthly', '0.5')];
                }
            }

            // Topic pages with enough articles.
            foreach (app(TopicService::class)->forSitemap() as $topic) {
                $urls[] = ['url', ['loc' => url($topic->url()), 'lastmod' => $this->date($topic->updated_at), 'changefreq' => 'daily', 'priority' => '0.7']];
            }

            // Index rules: author pages kept out of search results are kept out of the sitemap too.
            $authors = $this->settings->get('indexing.noindex_authors', false) ? [] : $this->authors->activeForSitemap();

            foreach ($authors as $author) {
                if ($this->listable($author)) {
                    $urls[] = ['url', $this->entry(url($author->url()), $author->updated_at, $author->seo, 'weekly', '0.4')];
                }
            }

            return Xml::document('urlset', ['xmlns' => self::SITEMAP_NS], $urls);
        });
    }

    /** One file of the article sitemap, or null when the page does not exist. */
    public function articles(int $page): ?string
    {
        // Page 1 always exists (empty for a new site), so the index never points to a 404.
        if ($page < 1 || $page > max(1, $this->articlePages())) {
            return null;
        }

        return ContentCache::remember("sitemap_articles_{$page}", function () use ($page): string {
            $urls = $this->articles->forSitemap(($page - 1) * self::PER_FILE, self::PER_FILE)
                ->map(function (Article $article): array {
                    $entry = $this->entry(url($article->url()), $article->updated_at, $article->seo);

                    if ($image = $article->imageUrl()) {
                        $entry['image:image'] = ['image:loc' => url($image)];
                    }

                    return ['url', $entry];
                })
                ->all();

            return Xml::document('urlset', [
                'xmlns' => self::SITEMAP_NS,
                'xmlns:image' => 'http://www.google.com/schemas/sitemap-image/1.1',
            ], $urls);
        });
    }

    /** The Google News sitemap, or null when it is turned off in the site settings. */
    public function news(): ?string
    {
        if (! $this->settings->get('seo.news_sitemap', true)) {
            return null;
        }

        return ContentCache::remember('sitemap_news', function (): string {
            $publication = (string) ($this->settings->get('seo.news_publication_name') ?: tenant('name'));

            $urls = $this->articles->forNewsSitemap(now()->subHours(self::NEWS_HOURS), self::NEWS_LIMIT)
                ->map(function (Article $article) use ($publication): array {
                    $keywords = $article->seo?->news_keywords ?: $article->tags->pluck('name')->all();

                    return ['url', [
                        'loc' => url($article->url()),
                        'news:news' => [
                            'news:publication' => ['news:name' => $publication, 'news:language' => 'en'],
                            'news:publication_date' => $article->published_at?->toAtomString(),
                            'news:title' => $article->title,
                            'news:keywords' => $keywords !== [] ? implode(', ', array_slice($keywords, 0, 10)) : null,
                        ],
                    ]];
                })
                ->all();

            return Xml::document('urlset', [
                'xmlns' => self::SITEMAP_NS,
                'xmlns:news' => 'http://www.google.com/schemas/sitemap-news/0.9',
            ], $urls);
        });
    }

    protected function articlePages(): int
    {
        return (int) ceil($this->articles->countForSitemap() / self::PER_FILE);
    }

    /** Categories, pages and authors leave the sitemap when excluded or noindex. */
    protected function listable(Model $item): bool
    {
        /** @var SeoMeta|null $seo */
        $seo = $item->getRelationValue('seo');

        return ! ($seo?->sitemap_exclude ?? false) && ($seo?->robots_index ?? true);
    }

    /** @return array<string, string|null> */
    protected function entry(string $loc, ?CarbonInterface $updated, ?SeoMeta $seo, ?string $changefreq = null, ?string $priority = null): array
    {
        return [
            'loc' => $loc,
            'lastmod' => $this->date($updated),
            'changefreq' => $seo?->sitemap_changefreq ?: $changefreq,
            'priority' => $seo?->sitemap_priority !== null ? number_format((float) $seo->sitemap_priority, 1) : $priority,
        ];
    }

    protected function date(?CarbonInterface $date): ?string
    {
        return $date?->toAtomString();
    }
}
