<?php

declare(strict_types=1);

namespace Modules\Articles\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Models\Tag;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Articles\Repositories\Contracts\TagRepositoryInterface;
use Modules\Authors\Models\Author;
use Modules\Authors\Repositories\Contracts\AuthorRepositoryInterface;

/**
 * Read side of the public sites: what each page shows. The same data goes to every
 * theme; themes only decide how to present it (resources/themes/README.md).
 */
class PublicContentService
{
    public const PER_PAGE = 15;

    public const MOST_READ_DAYS = 30;

    public function __construct(
        protected ArticleRepositoryInterface $articles,
        protected CategoryRepositoryInterface $categories,
        protected TagRepositoryInterface $tags,
        protected AuthorRepositoryInterface $authors,
    ) {
    }

    /**
     * @return array{featured: Collection, latest: Collection, breaking: Collection, sections: Collection, mostRead: Collection}
     */
    public function home(): array
    {
        $featured = $this->articles->featuredLive(5);

        // No featured articles yet: the newest ones lead the page.
        if ($featured->isEmpty()) {
            $featured = $this->articles->latestLive(5);
        }

        $sections = $this->categories->homeSections(6)
            ->map(fn (Category $category) => [
                'category' => $category,
                'articles' => $this->articles->latestLiveInCategories($this->categoryIds($category), 5),
            ])
            ->filter(fn (array $section) => $section['articles']->isNotEmpty())
            ->values();

        return [
            'featured' => $featured,
            'latest' => $this->articles->latestLive(12, $featured->modelKeys()),
            'breaking' => $this->articles->breakingLive(5),
            'sections' => $sections,
            'mostRead' => $this->mostRead(),
        ];
    }

    /**
     * What a site path points to: an article ("crypto/bitcoin/slug"), a category
     * ("crypto" or "crypto/bitcoin"), or nothing. An article found under an old
     * category path comes back with "redirect" set to its current URL.
     *
     * @return array{type: 'article', article: Article, redirect: ?string}|array{type: 'category', category: Category}|null
     */
    public function resolvePath(string $path): ?array
    {
        $path = trim($path, '/');

        if ($category = $this->categories->findActiveByPath($path)) {
            return ['type' => 'category', 'category' => $category];
        }

        $slug = basename($path);
        $article = $slug !== '' ? $this->articles->findLiveBySlug($slug) : null;

        if ($article === null) {
            return null;
        }

        return [
            'type' => 'article',
            'article' => $article,
            'redirect' => $article->path() !== $path ? $article->url() : null,
        ];
    }

    /**
     * @return array{related: Collection, mostRead: Collection}
     */
    public function articleExtras(Article $article): array
    {
        return [
            'related' => $this->articles->relatedLive($article, 4),
            'mostRead' => $this->mostRead(),
        ];
    }

    /** Articles of the category and its sub-categories. */
    public function categoryArticles(Category $category): LengthAwarePaginator
    {
        return $this->articles->paginateLiveInCategories($this->categoryIds($category), self::PER_PAGE);
    }

    public function findTag(string $slug): ?Tag
    {
        return $this->tags->findBySlug($slug);
    }

    public function tagArticles(Tag $tag): LengthAwarePaginator
    {
        return $this->articles->paginateLiveByTag($tag->id, self::PER_PAGE);
    }

    public function findAuthor(string $slug): ?Author
    {
        return $this->authors->findActiveBySlug($slug);
    }

    public function authorArticles(Author $author): LengthAwarePaginator
    {
        return $this->articles->paginateLiveByAuthor($author->id, self::PER_PAGE);
    }

    /** Null when the query is too short to search. */
    public function search(string $query): ?LengthAwarePaginator
    {
        $query = trim($query);

        return mb_strlen($query) < 2 ? null : $this->articles->searchLive(mb_substr($query, 0, 100), self::PER_PAGE);
    }

    public function mostRead(int $limit = 5): Collection
    {
        return $this->articles->mostReadLive($limit, self::MOST_READ_DAYS);
    }

    /** @return Collection<int, Category> */
    public function menu(): Collection
    {
        return $this->categories->menu();
    }

    /** @return list<int> */
    protected function categoryIds(Category $category): array
    {
        return array_merge([$category->id], $category->children->modelKeys());
    }
}
