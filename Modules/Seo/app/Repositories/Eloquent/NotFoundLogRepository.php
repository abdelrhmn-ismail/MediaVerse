<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Seo\Models\NotFoundLog;
use Modules\Seo\Repositories\Contracts\NotFoundLogRepositoryInterface;

/**
 * @extends BaseRepository<NotFoundLog>
 */
class NotFoundLogRepository extends BaseRepository implements NotFoundLogRepositoryInterface
{
    protected string $model = NotFoundLog::class;

    public function recordHit(string $path, ?string $referrer): void
    {
        $now = now();

        // One statement, safe when the same URL is requested many times at once.
        $this->query()->upsert(
            [['path' => $path, 'hits' => 1, 'referrer' => $referrer, 'last_hit_at' => $now, 'created_at' => $now, 'updated_at' => $now]],
            ['path'],
            ['hits' => DB::raw('hits + 1'), 'referrer' => $referrer,'last_hit_at' => $now, 'updated_at' => $now],
        );
    }

    public function deleteByPath(string $path): void
    {
        $this->query()->where('path', $path)->delete();
    }

    public function pruneNotHitSince(CarbonInterface $before): int
    {
        return $this->query()->where('last_hit_at', '<', $before)->delete();
    }

    public function countHitSince(CarbonInterface $since): int
    {
        return $this->query()->where('last_hit_at', '>=', $since)->count();
    }
}
