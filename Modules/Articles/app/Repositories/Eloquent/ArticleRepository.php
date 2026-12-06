<?php

declare(strict_types=1);

namespace Modules\Articles\Repositories\Eloquent;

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
        $this->query()->whereKey($articleId)->increment('views_count');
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
}
