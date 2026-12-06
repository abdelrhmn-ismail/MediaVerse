<?php

declare(strict_types=1);

namespace Modules\Activity\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Modules\Activity\Models\ActivityLog;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<ActivityLog>
 */
interface ActivityRepositoryInterface extends RepositoryInterface
{
    /** Distinct admin names that appear in the log (for filters). */
    public function adminNames(): Collection;

    /** Distinct subject types that appear in the log (for filters). */
    public function subjectTypes(): Collection;

    /** Deletes entries older than the date; returns how many. */
    public function deleteOlderThan(CarbonInterface $date): int;
}
