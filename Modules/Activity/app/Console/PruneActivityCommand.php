<?php

declare(strict_types=1);

namespace Modules\Activity\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Activity\Services\ActivityService;

class PruneActivityCommand extends Command
{
    protected $signature = 'activity:prune';

    protected $description = 'Delete activity log entries older than the retention period on every site';

    public function handle(): int
    {
        $days = (int) config('activity.retention_days', 365);
        $deleted = 0;

        tenancy()->runForMultiple(null, function (Tenant $site) use ($days, &$deleted): void {
            $deleted += app(ActivityService::class)->prune($days);
        });

        $this->info("Deleted {$deleted} old activity entries.");

        return self::SUCCESS;
    }
}
