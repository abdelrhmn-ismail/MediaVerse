<?php

declare(strict_types=1);

namespace Modules\Distribution\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Distribution\Services\DistributionService;

/**
 * php artisan distribution:send [--site=finance]
 * Sends posts that are still waiting a few minutes after their article went live (the queued job
 * was lost: no worker running, a restart). Runs every 5 minutes.
 */
class SendWaitingCommand extends Command
{
    protected $signature = 'distribution:send {--site=* : Site ids (default: all)}';

    protected $description = 'Send social posts and web push notifications still waiting, on every site';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site): void {
            $sent = app(DistributionService::class)->sendWaiting();

            if ($sent > 0) {
                $this->components->info("{$site->name}: {$sent} posts sent");
            }
        });

        return self::SUCCESS;
    }
}
