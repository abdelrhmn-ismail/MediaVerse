<?php

declare(strict_types=1);

namespace Modules\Analytics\Console;

use Illuminate\Console\Command;
use Modules\Analytics\Services\RollupService;

class PruneCommand extends Command
{
    protected $signature = 'analytics:prune';

    protected $description = 'Delete raw visits and page views older than the retention period (daily stats are kept)';

    public function handle(RollupService $rollup): int
    {
        $days = (int) config('analytics.retention_days', 400);
        $deleted = $rollup->pruneSites($days);

        $this->components->info("Deleted {$deleted} visit(s) older than {$days} days.");

        return self::SUCCESS;
    }
}
