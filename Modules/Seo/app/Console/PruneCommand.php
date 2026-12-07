<?php

declare(strict_types=1);

namespace Modules\Seo\Console;

use Illuminate\Console\Command;
use Modules\Seo\Services\IndexNowService;
use Modules\Seo\Services\NotFoundService;

class PruneCommand extends Command
{
    protected $signature = 'seo:prune';

    protected $description = 'Delete missing URLs not requested for a while (404 monitor) and old IndexNow ping logs, on every site';

    public function handle(NotFoundService $notFound, IndexNowService $indexNow): int
    {
        $days = (int) config('seo.not_found.retention_days', 90);
        $deleted = $notFound->pruneSites($days);
        $pings = $indexNow->pruneSites((int) config('seo.indexnow.keep_days', 90));

        $this->components->info("Deleted {$deleted} missing URL(s) not requested for {$days} days and {$pings} old IndexNow ping log(s).");

        return self::SUCCESS;
    }
}
