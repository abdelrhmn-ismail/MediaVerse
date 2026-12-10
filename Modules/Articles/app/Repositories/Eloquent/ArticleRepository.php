<?php

declare(strict_types=1);

namespace Modules\Articles\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Article>
 */
class ArticleRepository extends BaseRepository implements ArticleRepositoryInterface
{
    protected string $model = Article::class;

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->query()->withTrashed()->where('slug', $slug)->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->exists();
    }

    public function syncTags(Article $article, array $tagIds): void
    {
        $article->tags()->sync($tagIds);
    }

    public function dueScheduled(): Collection
    {
        return $this->query()
            ->where('status', ArticleStatus::Scheduled)
            ->where('published_at', '<=', now())
            ->get();
    }

    public function incrementViews(int $articleId): void
    {
        // On the base query: a view must not change updated_at (the article's dateModified and sitemap lastmod).
        $this->query()->whereKey($articleId)->toBase()->increment('views_count');
    }

    public function countPublishedBetween(\Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to): int
    {
        return $this->query()->where('status', ArticleStatus::Published)->whereBetween('published_at', [$from, $to])->count();
    }

    public function restore(Article $article): void
    {
        $article->restore();
    }

    public function forceDelete(Article $article): void
    {
        $article->forceDelete();
    }

    public function latestLive(int $limit, array $exceptIds = []): Collection
    {
        return $this->live()->when($exceptIds !== [], fn ($q) => $q->whereKeyNot($exceptIds))->limit($limit)->get();
    }

    public function featuredLive(int $limit): Collection
    {
        return $this->live()->where('is_featured', true)->limit($limit)->get();
    }

    public function breakingLive(int $limit): Collection
    {
        return $this->live()->where('is_breaking', true)->where('published_at', '>=', now()->subDays(2))->limit($limit)->get();
    }

    public function latestLiveInCategories(array $categoryIds, int $limit): Collection
    {
        return $this->live()->whereIn('category_id', $categoryIds)->limit($limit)->get();
    }

    public function paginateLiveInCategories(array $categoryIds, int $perPage): LengthAwarePaginator
    {
        return $this->live()->whereIn('category_id', $categoryIds)->paginate($perPage);
    }

    public function paginateLiveByTag(int $tagId, int $perPage): LengthAwarePaginator
    {
        return $this->live()->whereHas('tags', fn ($q) => $q->whereKey($tagId))->paginate($perPage);
    }

    public function paginateLiveByAuthor(int $authorId, int $perPage): LengthAwarePaginator
    {
        return $this->live()->where('author_id', $authorId)->paginate($perPage);
    }

    public function searchLive(string $term, int $perPage): LengthAwarePaginator
    {
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';

        return $this->live()
            ->where(fn ($q) => $q->where('title', 'like', $like)->orWhere('excerpt', 'like', $like)->orWhere('subtitle', 'like', $like))
            ->paginate($perPage)
            ->withQueryString();
    }

    public function liveByIds(array $ids): Collection
    {
        return $ids === [] ? new Collection : $this->live()->whereKey(array_unique($ids))->get()->keyBy('id');
    }

    public function mostReadLive(int $limit, int $days): Collection
    {
        return $this->live()
            ->where('published_at', '>=', now()->subDays($days))
            ->reorder()
            ->orderByDesc('views_count')
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    public function relatedLive(Article $article, int $limit): Collection
    {
        $tagIds = $article->tags->modelKeys();

        return $this->live()
            ->whereKeyNot($article->getKey())
            ->where(fn ($q) => $q->where('category_id', $article->category_id)
                ->when($tagIds !== [], fn ($q) => $q->orWhereHas('tags', fn ($t) => $t->whereIn('tags.id', $tagIds))))
            ->reorder()
            ->orderByRaw('category_id = ? desc', [$article->category_id])
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    public function findLiveBySlug(string $slug): ?Article
    {
        return $this->live()->with(['tags', 'seo', 'author'])->where('slug', $slug)->first();
    }

    /** Live articles, newest first, with what cards need. */
    public function titlesSince(\Carbon\CarbonInterface $since): array
    {
        return $this->query()
            ->where('status', '!=', ArticleStatus::Archived)
            ->where(fn (Builder $q) => $q->where('created_at', '>=', $since)->orWhere('published_at', '>=', $since))
            ->pluck('title', 'id')
            ->all();
    }

    public function liveWithTitleWords(array $words, int $limit): Collection
    {
        $words = array_slice(array_values(array_filter($words, static fn (string $word): bool => mb_strlen($word) >= 3)), 0, 8);

        if ($words === []) {
            return new Collection;
        }

        return $this->live()
            ->where(function (Builder $q) use ($words): void {
                foreach ($words as $word) {
                    $q->orWhere('title', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word).'%');
                }
            })
            ->limit($limit)
            ->get();
    }

    public function withTitleWords(array $words, int $limit): Collection
    {
        $words = array_slice(array_values(array_filter($words, static fn (string $word): bool => mb_strlen($word) >= 2)), 0, 8);

        if ($words === []) {
            return new Collection;
        }

        $query = $this->query();

        foreach ($words as $word) {
            $query->where('title', 'like', '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $word).'%');
        }

        return $query->latest('id')->limit($limit)->get();
    }

    public function livePublishedBetween(\Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to, int $limit): Collection
    {
        return $this->query()->live()->with('category.parent')
            ->whereBetween('published_at', [$from, $to])
            ->orderBy('published_at')
            ->limit($limit)
            ->get();
    }

    protected function live(): Builder
    {
        return $this->query()->live()->with(['category.parent', 'author'])->orderByDesc('published_at');
    }

    public function scheduledAndPublishedBetween(\Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to): Collection
    {
        return $this->query()
            ->whereIn('status', [ArticleStatus::Scheduled, ArticleStatus::Published])
            ->whereBetween('published_at', [$from, $to])
            ->orderBy('published_at')
            ->get(['id', 'title', 'status', 'published_at']);
    }

    public function latestDrafts(int $limit): Collection
    {
        return $this->query()->where('status', ArticleStatus::Draft)->latest('updated_at')->limit($limit)->get(['id', 'title', 'status', 'updated_at']);
    }

    public function pendingReview(int $limit): Collection
    {
        return $this->query()->where('status', ArticleStatus::Pending)->oldest('updated_at')->limit($limit)->get(['id', 'title', 'status', 'updated_at']);
    }

    public function nextScheduled(int $limit): Collection
    {
        return $this->query()->where('status', ArticleStatus::Scheduled)->orderBy('published_at')->limit($limit)->get(['id', 'title', 'status', 'published_at']);
    }

    public function recentlyPublished(int $limit): Collection
    {
        return $this->query()->live()->latest('published_at')->limit($limit)->get(['id', 'title', 'status', 'published_at', 'views_count']);
    }

    public function allForExport(): iterable
    {
        return $this->query()->with(['category.parent', 'author', 'seo'])->lazyById(500);
    }

    public function countForSitemap(): int
    {
        return $this->sitemapQuery()->count();
    }

    public function forSitemap(int $offset, int $limit): Collection
    {
        return $this->sitemapQuery()
            ->with(['category.parent', 'seo'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->offset($offset)
            ->limit($limit)
            ->get();
    }

    public function forNewsSitemap(\Carbon\CarbonInterface $since, int $limit): Collection
    {
        return $this->sitemapQuery()
            ->where('published_at', '>=', $since)
            ->with(['category.parent', 'tags', 'seo'])
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    public function lastLiveChange(): ?\Carbon\CarbonInterface
    {
        $value = $this->query()->live()->max('updated_at');

        return $value !== null ? \Illuminate\Support\Carbon::parse($value) : null;
    }

    public function categoryAndAuthorOf(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->query()
            ->withTrashed()
            ->whereKey($ids)
            ->with(['category:id,name', 'author:id,name'])
            ->get(['id', 'category_id', 'author_id'])
            ->mapWithKeys(fn (Article $article): array => [$article->id => [
                'category_id' => $article->category_id,
                'category' => $article->category?->name,
                'author_id' => $article->author_id,
                'author' => $article->author?->name,
            ]])
            ->all();
    }

    /** Live articles not left out of sitemaps and not marked noindex. */
    protected function sitemapQuery(): Builder
    {
        return $this->query()->live()->whereDoesntHave('seo', fn (Builder $q) => $q
            ->where('sitemap_exclude', true)
            ->orWhere('robots_index', false));
    }

    public function countWithStatus(\Modules\Articles\Enums\ArticleStatus $status): int
    {
        return $this->query()->where('status', $status)->count();
    }

    public function idsBySlugs(array $slugs): array
    {
        if ($slugs === []) {
            return [];
        }

        return $this->query()->whereIn('slug', array_values(array_unique($slugs)))->pluck('id', 'slug')->map(static fn ($id): int => (int) $id)->all();
    }

    public function saveTitleQuietly(Article $article, string $title): void
    {
        $this->query()->whereKey($article->id)->toBase()->update(['title' => $title]);
        $article->setRawAttributes(['title' => $title] + $article->getAttributes(), true);
    }

    public function saveQuietly(Article $article, array $attributes): void
    {
        $article->timestamps = false;
        $article->fill($attributes)->save();
        $article->timestamps = true;
    }

    public function saveBodyQuietly(Article $article, string $body): void
    {
        $article->timestamps = false;
        $article->body = $body;
        $article->save();
        $article->timestamps = true;
    }

    public function paginateLiveForTopic(array $terms, int $perPage): LengthAwarePaginator
    {
        return $this->forTopic($this->live(), $terms)->paginate($perPage);
    }

    public function countLiveForTopic(array $terms): int
    {
        return $this->forTopic($this->query()->live(), $terms)->count();
    }

    /**
     * @param  list<string>  $terms
     */
    protected function forTopic(Builder $query, array $terms): Builder
    {
        $terms = array_values(array_filter(array_map('trim', $terms), static fn (string $t): bool => mb_strlen($t) >= 2));

        if ($terms === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function (Builder $q) use ($terms): void {
            foreach ($terms as $term) {
                // Whole words only ("Fed" is not "Federer"); MySQL's ICU regular expressions, case-insensitive.
                $q->orWhereRaw('title REGEXP ?', ['\\b'.preg_quote($term).'\\b']);
            }

            $q->orWhereHas('tags', fn (Builder $t) => $t->whereIn('name', $terms));
        });
    }

    public function lastPublishedPerCategory(): array
    {
        return $this->query()->live()
            ->selectRaw('category_id, MAX(published_at) last')
            ->groupBy('category_id')
            ->pluck('last', 'category_id')
            ->mapWithKeys(static fn ($last, $id): array => [(int) $id => (string) $last])
            ->all();
    }

    public function livePublishedSinceIn(\Carbon\CarbonInterface $since, array $categoryIds, int $limit): Collection
    {
        return $this->query()->live()
            ->whereIn('category_id', $categoryIds)
            ->where('published_at', '>=', $since)
            ->orderBy('published_at')
            ->limit($limit)
            ->get();
    }
}
