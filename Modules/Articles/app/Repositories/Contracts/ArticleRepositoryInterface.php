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

    public function countWithStatus(\Modules\Articles\Enums\ArticleStatus $status): int;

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

    /**
     * Live articles with the given ids, keyed by id (for cached id lists). Ids that are
     * no longer live are left out.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Article>
     */
    public function liveByIds(array $ids): Collection;

    /** Most viewed among articles published in the last $days days. */
    public function mostReadLive(int $limit, int $days): Collection;

    /** Same category first, then shared tags. */
    public function relatedLive(Article $article, int $limit): Collection;

    /** Live article by slug, with category, author, tags and SEO data. */
    public function findLiveBySlug(string $slug): ?Article;

    // Admin content operations

    /** Scheduled and published articles whose published_at falls in the range, oldest first. */
    public function scheduledAndPublishedBetween(\Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to): Collection;

    /** Drafts, last edited first. */
    public function latestDrafts(int $limit): Collection;

    /** Articles waiting for an editor, oldest first (first come, first reviewed). */
    public function pendingReview(int $limit): Collection;

    /** Scheduled articles, next to go live first. */
    public function nextScheduled(int $limit): Collection;

    /** Live articles, newest first. */
    public function recentlyPublished(int $limit): Collection;

    /**
     * Every article of the site (not trashed) for exports, with category, author and SEO data, one at a time.
     *
     * @return iterable<int, Article>
     */
    public function allForExport(): iterable;

    /** Number of live articles that may appear in sitemaps (not excluded, not noindex). */
    public function countForSitemap(): int;

    /** One page of live sitemap articles, newest first, with category and SEO data. */
    public function forSitemap(int $offset, int $limit): Collection;

    /** Live sitemap articles published since a moment (news sitemap), newest first. */
    public function forNewsSitemap(\Carbon\CarbonInterface $since, int $limit): Collection;

    /** Newest live article's last change (published or edited), for sitemap "lastmod". */
    public function lastLiveChange(): ?\Carbon\CarbonInterface;

    /**
     * Category and author of the given articles (trashed ones too), for analytics roll-ups.
     *
     * @param  list<int>  $ids
     * @return array<int, array{category_id: ?int, category: ?string, author_id: ?int, author: ?string}> keyed by article id
     */
    public function categoryAndAuthorOf(array $ids): array;

    /** @return array<int, string> id => title of articles created or published since then (archived ones left out) */
    public function titlesSince(\Carbon\CarbonInterface $since): array;

    /**
     * Live articles whose title holds any of these words, newest first (link suggestions for the newsroom).
     *
     * @param  list<string>  $words
     */
    public function liveWithTitleWords(array $words, int $limit): Collection;

    /**
     * Articles of any status (not deleted) whose title holds every one of these words, newest
     * first (the dashboard assistant's article search).
     *
     * @param  list<string>  $words
     */
    public function withTitleWords(array $words, int $limit): Collection;

    /** Live articles published between these times, oldest first (index checks). */
    public function livePublishedBetween(\Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to, int $limit): Collection;

    /**
     * Ids of the (not deleted) articles with these slugs.
     *
     * @param  list<string>  $slugs
     * @return array<string, int> slug => id
     */
    public function idsBySlugs(array $slugs): array;

    /**
     * Saves fields without changing updated_at (dateModified): SEO fixes are not news.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function saveQuietly(Article $article, array $attributes): void;

    /** Saves a new body without touching updated_at (added links are not a content change). */
    public function saveBodyQuietly(Article $article, string $body): void;

    /** Changes the headline only (no updated_at, no events): headline tests swap it back and forth. */
    public function saveTitleQuietly(Article $article, string $title): void;

    /**
     * Live articles whose title has one of the terms as a whole word, or with a tag of that name.
     *
     * @param  list<string>  $terms
     */
    public function paginateLiveForTopic(array $terms, int $perPage): LengthAwarePaginator;

    /** @param  list<string>  $terms */
    public function countLiveForTopic(array $terms): int;

    /**
     * When each category last had a live article published.
     *
     * @return array<int, string> category id => date time
     */
    public function lastPublishedPerCategory(): array;

    /**
     * Live articles published since then in these categories, oldest first.
     *
     * @param  list<int>  $categoryIds
     * @return Collection<int, Article>
     */
    public function livePublishedSinceIn(\Carbon\CarbonInterface $since, array $categoryIds, int $limit): Collection;
}
