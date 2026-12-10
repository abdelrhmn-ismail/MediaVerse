<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Enums\SeoFixStatus;
use Modules\Newsroom\Models\SeoFix;
use Modules\Newsroom\Repositories\Contracts\SeoFixRepositoryInterface;

/**
 * @extends BaseRepository<SeoFix>
 */
class SeoFixRepository extends BaseRepository implements SeoFixRepositoryInterface
{
    protected string $model = SeoFix::class;

    public function articleIdsSince(CarbonInterface $since): array
    {
        return $this->query()->where('created_at', '>=', $since)->distinct()->pluck('article_id')->map(static fn ($id): int => (int) $id)->all();
    }

    public function countSince(CarbonInterface $since, bool $automaticOnly): int
    {
        return $this->query()->where('created_at', '>=', $since)->when($automaticOnly, fn ($q) => $q->whereNull('admin_user_id'))->count();
    }

    public function countPending(): int
    {
        return $this->query()->where('status', SeoFixStatus::Pending)->count();
    }

    public function pendingFor(int $articleId): ?SeoFix
    {
        return $this->query()->where('article_id', $articleId)->where('status', SeoFixStatus::Pending)->latest('id')->first();
    }
}
