<?php

declare(strict_types=1);

namespace Modules\Distribution\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Distribution\Enums\Channel;
use Modules\Distribution\Models\DistributionPost;

/**
 * @extends RepositoryInterface<DistributionPost>
 */
interface DistributionPostRepositoryInterface extends RepositoryInterface
{
    /** A new pending row for the article and channel; null when one already exists. */
    public function createPending(int $articleId, Channel $channel): ?DistributionPost;

    /**
     * Marks a pending post as being sent (one attempt more). False when another worker took it
     * first or it is not pending any more.
     */
    public function claim(DistributionPost $post): bool;

    /** @return Collection<int, DistributionPost> pending posts of one article */
    public function pendingForArticle(int $articleId): Collection;

    /**
     * Posts still pending since before $before (their queued job was lost), and posts stuck in
     * "sending" since before $stuckBefore (the worker died) — set back to pending.
     *
     * @return Collection<int, int> article ids
     */
    public function articlesWaitingSince(CarbonInterface $before, CarbonInterface $stuckBefore): Collection;

    /** @return array<string, int> by status value */
    public function countsByStatus(): array;

    /** The article's post on that channel waits to be sent again (made when missing). False while it is being sent. */
    public function requeue(int $articleId, Channel $channel): bool;
}
