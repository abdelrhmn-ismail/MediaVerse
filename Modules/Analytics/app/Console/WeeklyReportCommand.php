<?php

declare(strict_types=1);

namespace Modules\Analytics\Console;

use Illuminate\Console\Command;
use Modules\Analytics\Services\WeeklyReportService;

/**
 * Emails each active site's weekly analytics summary to its editors. Scheduled weekly
 * (config analytics.weekly_report); can be run by hand:
 *
 *   php artisan analytics:weekly-report
 *   php artisan analytics:weekly-report --site=finance
 */
class WeeklyReportCommand extends Command
{
    protected $signature = 'analytics:weekly-report {--site= : Only this site}';

    protected $description = 'Email the weekly analytics summary of every site to its editors';

    public function handle(WeeklyReportService $reports): int
    {
        $sent = $reports->sendAll($this->option('site') ?: null);

        $this->components->info("Sent {$sent} weekly summary email(s).");

        return self::SUCCESS;
    }
}
