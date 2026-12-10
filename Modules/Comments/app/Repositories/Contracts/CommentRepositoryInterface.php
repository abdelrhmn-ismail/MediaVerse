<?php

declare(strict_types=1);

namespace Modules\Comments\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Comments\Enums\CommentStatus;
use Modules\Comments\Models\Comment;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Comment>
 */
interface CommentRepositoryInterface extends RepositoryInterface
{
    /**
     * Approved top-level comments of an article, oldest first, each with its approved
     * replies (oldest first) loaded as "replies".
     *
     * @return Collection<int, Comment>
     */
    public function approvedThread(int $articleId): Collection;

    /** Approved comments and replies of an article. */
    public function countApprovedForArticle(int $articleId): int;

    public function countByStatus(CommentStatus $status): int;

    /**
     * Articles with at least $min approved comments written since then, most first.
     *
     * @return array<int, int> article id => comments
     */
    public function articlesWithCommentsSince(\Carbon\CarbonInterface $since, int $min, int $limit): array;
}
