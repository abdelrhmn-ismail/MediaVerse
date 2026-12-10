<?php

declare(strict_types=1);

namespace Modules\Comments\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Modules\Comments\Enums\CommentStatus;
use Modules\Comments\Models\Comment;
use Modules\Comments\Repositories\Contracts\CommentRepositoryInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Comment>
 */
class CommentRepository extends BaseRepository implements CommentRepositoryInterface
{
    protected string $model = Comment::class;

    public function approvedThread(int $articleId): Collection
    {
        return $this->query()
            ->where('article_id', $articleId)
            ->whereNull('parent_id')
            ->where('status', CommentStatus::Approved)
            ->with(['replies' => fn ($query) => $query->where('status', CommentStatus::Approved)->oldest()->orderBy('id')])
            ->oldest()
            ->orderBy('id')
            ->get();
    }

    public function countApprovedForArticle(int $articleId): int
    {
        return $this->query()->where('article_id', $articleId)->where('status', CommentStatus::Approved)->count();
    }

    public function countByStatus(CommentStatus $status): int
    {
        return $this->query()->where('status', $status)->count();
    }

    public function articlesWithCommentsSince(\Carbon\CarbonInterface $since, int $min, int $limit): array
    {
        return $this->query()
            ->where('status', CommentStatus::Approved)
            ->where('created_at', '>=', $since)
            ->selectRaw('article_id, COUNT(*) total')
            ->groupBy('article_id')
            ->havingRaw('COUNT(*) >= ?', [$min])
            ->orderByDesc('total')
            ->limit($limit)
            ->pluck('total', 'article_id')
            ->mapWithKeys(static fn ($total, $id): array => [(int) $id => (int) $total])
            ->all();
    }
}
