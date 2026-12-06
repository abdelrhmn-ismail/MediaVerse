<?php

declare(strict_types=1);

namespace Modules\Seo\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Core\Support\ContentCache;
use Modules\Seo\Support\Xml;
use Modules\Sites\Services\SiteSettingsService;

/**
 * RSS 2.0 feeds: the whole site (/feed) and one category with its sub-categories
 * (/feed/{category path}). Newest ITEMS live articles, cached.
 */
class FeedService
{
    public const ITEMS = 30;

    public function __construct(
        protected ArticleRepositoryInterface $articles,
        protected CategoryRepositoryInterface $categories,
        protected SiteSettingsService $settings,
    ) {
    }

    public function site(): string
    {
        return ContentCache::remember('rss_site', fn (): string => $this->render(
            title: (string) tenant('name'),
            link: url('/'),
            self: url('/feed'),
            description: (string) ($this->settings->get('seo.home_description') ?: $this->settings->get('branding.tagline') ?: tenant('name')),
            articles: $this->articles->latestLive(self::ITEMS),
        ));
    }

    /** The feed of an active category, or null when there is no such category. */
    public function category(string $path): ?string
    {
        $category = $this->categories->findActiveByPath($path);

        if ($category === null) {
            return null;
        }

        return ContentCache::remember('rss_category_'.$category->id, fn (): string => $this->render(
            title: $category->name.' | '.tenant('name'),
            link: url($category->url()),
            self: url('/feed/'.$category->path()),
            description: (string) ($category->description ?: "Latest {$category->name} articles from ".tenant('name').'.'),
            articles: $this->articles->latestLiveInCategories($this->categoryIds($category), self::ITEMS),
        ));
    }

    /** @return list<int> */
    protected function categoryIds(Category $category): array
    {
        return [$category->id, ...$category->children->pluck('id')->all()];
    }

    /** @param  Collection<int, Article>  $articles */
    protected function render(string $title, string $link, string $self, string $description, Collection $articles): string
    {
        $channel = [
            'title' => $title,
            'link' => $link,
            'description' => $description,
            'language' => 'en',
            'lastBuildDate' => ($articles->first()?->published_at ?? now())->toRssString(),
            'atom:link' => ['@attributes' => ['href' => $self, 'rel' => 'self', 'type' => 'application/rss+xml']],
            'item' => $articles->map(fn (Article $article): array => $this->item($article))->values()->all(),
        ];

        return Xml::document('rss', [
            'version' => '2.0',
            'xmlns:atom' => 'http://www.w3.org/2005/Atom',
            'xmlns:dc' => 'http://purl.org/dc/elements/1.1/',
            'xmlns:media' => 'http://search.yahoo.com/mrss/',
        ], [['channel', $channel]]);
    }

    /** @return array<string, mixed> */
    protected function item(Article $article): array
    {
        $link = url($article->url());
        $image = $article->imageUrl();

        return [
            'title' => $article->title,
            'link' => $link,
            'guid' => ['@attributes' => ['isPermaLink' => 'true'], '@text' => $link],
            'pubDate' => $article->published_at?->toRssString(),
            'description' => $article->excerpt ?: Str::limit(trim(strip_tags($article->bodyHtml())), 300),
            'dc:creator' => $article->author?->name,
            'category' => $article->category->name,
            'media:content' => $image !== null ? ['@attributes' => ['url' => url($image), 'medium' => 'image']] : null,
        ];
    }
}
