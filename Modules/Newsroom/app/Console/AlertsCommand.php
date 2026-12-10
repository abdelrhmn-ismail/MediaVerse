<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\AlertService;
use Modules\Newsroom\Services\NewsroomService;

/**
 * php artisan newsroom:alerts [--site=finance]
 * Smart alerts about unusual numbers for every site that has them on (each hour, after the
 * analytics roll-up; see AlertService).
 */
class AlertsCommand extends Command
{
    protected $signature = 'newsroom:alerts
        {--site=* : Site ids (default: every site)}';

    protected $description = 'Look for unusual numbers and send smart alerts';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only): void {
            // A site named in --site is looked at even with the switch off.
            if ($only === [] && ! app(NewsroomService::class)->alertsEnabled()) {
                return;
            }

            $r = app(AlertService::class)->run();
            $this->components->info("{$site->name}: {$r['found']} unusual, {$r['new']} new alerts, {$r['sent']} sent on Telegram");
        });

        return self::SUCCESS;
    }
}
