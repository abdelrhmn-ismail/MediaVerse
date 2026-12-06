<?php

declare(strict_types=1);

namespace Modules\Activity\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\Activity\Models\ActivityLog;
use Modules\Activity\Repositories\Contracts\ActivityRepositoryInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<ActivityLog>
 */
class ActivityRepository extends BaseRepository implements ActivityRepositoryInterface
{
    protected string $model = ActivityLog::class;

    public function adminNames(): Collection
    {
        return $this->query()->whereNotNull('admin_name')->distinct()->orderBy('admin_name')->pluck('admin_name');
    }

    public function subjectTypes(): Collection
    {
        return $this->query()->distinct()->orderBy('subject_type')->pluck('subject_type');
    }

    public function deleteOlderThan(CarbonInterface $date): int
    {
        return $this->query()->where('created_at', '<', $date)->delete();
    }
}
