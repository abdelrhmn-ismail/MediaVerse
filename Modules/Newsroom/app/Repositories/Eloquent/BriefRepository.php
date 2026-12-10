<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Models\Brief;
use Modules\Newsroom\Repositories\Contracts\BriefRepositoryInterface;

/**
 * @extends BaseRepository<Brief>
 */
class BriefRepository extends BaseRepository implements BriefRepositoryInterface
{
    protected string $model = Brief::class;

    public function forDay(CarbonInterface $day): ?Brief
    {
        return $this->query()->whereDate('day', $day->toDateString())->first();
    }

    public function latestSince(CarbonInterface $since): ?Brief
    {
        return $this->query()->whereDate('day', '>=', $since->toDateString())->orderByDesc('day')->first();
    }
}
