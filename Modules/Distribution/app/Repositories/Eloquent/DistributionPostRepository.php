<?php

declare(strict_types=1);

namespace Modules\Distribution\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Distribution\Enums\Channel;
use Modules\Distribution\Enums\PostStatus;
use Modules\Distribution\Models\DistributionPost;
use Modules\Distribution\Repositories\Contracts\DistributionPostRepositoryInterface;

/**
 * @extends BaseRepository<DistributionPost>
 */
class DistributionPostRepository extends BaseRepository implements DistributionPostRepositoryInterface
{
    protected string $model = DistributionPost::class;

    public function createPending(int $articleId, Channel $channel): ?DistributionPost
    {
        // The unique (article_id, channel) index keeps it to one row even when two saves race.
        $post = $this->query()->createOrFirst(
            ['article_id' => $articleId, 'channel' => $channel],
            ['status' => PostStatus::Pending],
        );

        return $post->wasRecentlyCreated ? $post : null;
    }

    public function claim(DistributionPost $post): bool
    {
        $claimed = $this->query()
            ->whereKey($post->getKey())
            ->where('status', PostStatus::Pending)
            ->update(['status' => PostStatus::Sending, 'attempts' => $post->attempts + 1, 'updated_at' => now()]) === 1;

        if ($claimed) {
            $post->forceFill(['status' => PostStatus::Sending, 'attempts' => $post->attempts + 1])->syncOriginal();
        }

        return $claimed;
    }

    public function pendingForArticle(int $articleId): Collection
    {
        return $this->query()->where('article_id', $articleId)->where('status', PostStatus::Pending)->orderBy('id')->get();
    }

    public function articlesWaitingSince(CarbonInterface $before, CarbonInterface $stuckBefore): Collection
    {
        $this->query()
            ->where('status', PostStatus::Sending)
            ->where('updated_at', '<', $stuckBefore)
            ->update(['status' => PostStatus::Pending, 'updated_at' => now()->subDay()]);

        return $this->query()
            ->where('status', PostStatus::Pending)
            ->where('updated_at', '<', $before)
            ->distinct()
            ->pluck('article_id');
    }

    public function countsByStatus(): array
    {
        return $this->query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn (mixed $total): int => (int) $total)
            ->all();
    }

    public function requeue(int $articleId, Channel $channel): bool
    {
        $post = $this->query()->createOrFirst(['article_id' => $articleId, 'channel' => $channel], ['status' => PostStatus::Pending]);

        if ($post->wasRecentlyCreated) {
            return true;
        }

        if ($post->status === PostStatus::Sending) {
            return false;
        }

        $post->forceFill(['status' => PostStatus::Pending, 'error' => null])->save();

        return true;
    }
}
