<?php

declare(strict_types=1);

namespace Modules\Articles\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Modules\Articles\Models\Article;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Article>
 */
interface ArticleRepositoryInterface extends RepositoryInterface
{
    public function slugExists(string $slug, ?int $exceptId = null): bool;

    /** @param list<int> $tagIds */
    public function syncTags(Article $article, array $tagIds): void;

    /** Scheduled articles whose time has come. @return Collection<int, Article> */
    public function dueScheduled(): Collection;

    public function restore(Article $article): void;

    public function incrementViews(int $articleId): void;

    public function countPublishedBetween(\Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to): int;

    public function forceDelete(Article $article): void;

    // Public site (live articles only, with category, parent category and author loaded)

    /** @param  list<int>  $exceptIds */
    public function latestLive(int $limit, array $exceptIds = []): Collection;

    public function featuredLive(int $limit): Collection;

    public function breakingLive(int $limit): Collection;

    /** @param  list<int>  $categoryIds */
    public function latestLiveInCategories(array $categoryIds, int $limit): Collection;

    /** @param  list<int>  $categoryIds */
    public function paginateLiveInCategories(array $categoryIds, int $perPage): LengthAwarePaginator;

    public function paginateLiveByTag(int $tagId, int $perPage): LengthAwarePaginator;

    public function paginateLiveByAuthor(int $authorId, int $perPage): LengthAwarePaginator;

    public function searchLive(string $term, int $perPage): LengthAwarePaginator;

    /** Most viewed among articles published in the last $days days. */
    public function mostReadLive(int $limit, int $days): Collection;

    /** Same category first, then shared tags. */
    public function relatedLive(Article $article, int $limit): Collection;

    /** Live article by slug, with category, author, tags and SEO data. */
    public function findLiveBySlug(string $slug): ?Article;
}
