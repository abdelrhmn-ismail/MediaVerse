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

    public function countSince(CarbonInterface $since, ?bool $sections = null): int
    {
        return $this->query()
            ->where('created_at', '>=', $since)
            ->when($sections === true, fn ($q) => $q->whereJsonContains('reasons', ['kind' => 'search']))
            ->when($sections === false, fn ($q) => $q->whereJsonDoesntContain('reasons', ['kind' => 'search']))
            ->count();
    }

    public function countPending(): int
    {
        return $this->query()->where('status', RefreshStatus::Pending)->count();
    }

    public function pending(int $limit): \Illuminate\Database\Eloquent\Collection
    {
        return $this->query()->where('status', RefreshStatus::Pending)->orderBy('id')->limit($limit)->get();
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
