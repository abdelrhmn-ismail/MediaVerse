<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Enums\RefreshStatus;
use Modules\Newsroom\Models\Refresh;
use Modules\Newsroom\Repositories\Contracts\RefreshRepositoryInterface;

/**
 * @extends BaseRepository<Refresh>
 */
class RefreshRepository extends BaseRepository implements RefreshRepositoryInterface
{
    protected string $model = Refresh::class;

    public function articleIdsSince(CarbonInterface $since): array
    {
        return $this->query()->where('created_at', '>=', $since)->distinct()->pluck('article_id')->map(static fn ($id): int => (int) $id)->all();
    }

    public function countSince(CarbonInterface $since): int
    {
        return $this->query()->where('created_at', '>=', $since)->count();
    }

    public function countPending(): int
    {
        return $this->query()->where('status', RefreshStatus::Pending)->count();
    }

    public function dismissPendingOf(int $articleId, int $exceptId): int
    {
        return $this->query()
            ->where('article_id', $articleId)
            ->where('status', RefreshStatus::Pending)
            ->whereKeyNot($exceptId)
            ->update(['status' => RefreshStatus::Dismissed, 'updated_at' => now()]);
    }
}
