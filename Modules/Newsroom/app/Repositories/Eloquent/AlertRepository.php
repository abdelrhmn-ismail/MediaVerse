<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Enums\AlertKind;
use Modules\Newsroom\Models\Alert;
use Modules\Newsroom\Repositories\Contracts\AlertRepositoryInterface;

/**
 * @extends BaseRepository<Alert>
 */
class AlertRepository extends BaseRepository implements AlertRepositoryInterface
{
    protected string $model = Alert::class;

    public function existsSince(AlertKind $kind, string $subject, CarbonInterface $since): bool
    {
        return $this->query()->where('kind', $kind)->where('subject', $subject)->where('created_at', '>=', $since)->exists();
    }

    public function openSince(CarbonInterface $since, int $limit): Collection
    {
        return $this->query()->whereNull('seen_at')->where('created_at', '>=', $since)->orderByDesc('id')->limit($limit)->get();
    }

    public function closeAll(): int
    {
        return $this->query()->whereNull('seen_at')->update(['seen_at' => now()]);
    }
}
