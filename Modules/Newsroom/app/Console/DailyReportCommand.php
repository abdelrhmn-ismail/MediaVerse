<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\DailyReportService;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Newsroom\Services\TelegramService;

/**
 * php artisan newsroom:daily-report
 * Sends the day's newsroom numbers of every site with the newsroom on to the owner's Telegram (21:00).
 */
class DailyReportCommand extends Command
{
    protected $signature = 'newsroom:daily-report {--day= : Day (Y-m-d), default today}';

    protected $description = 'Send the newsroom daily report to Telegram';

    public function handle(TelegramService $telegram): int
    {
        $day = CarbonImmutable::parse($this->option('day') ?: 'today');
        $sites = [];

        tenancy()->runForMultiple(null, function (Tenant $site) use ($day, &$sites): void {
            if (app(NewsroomService::class)->isEnabled()) {
                $sites[$site->name] = app(DailyReportService::class)->forSite($day);
            }
        });

        $message = DailyReportService::message($day, $sites);
        $this->line(strip_tags($message));

        if ($sites !== [] && $telegram->wants('daily')) {
            $telegram->send($message);
        }

        return self::SUCCESS;
    }
}
