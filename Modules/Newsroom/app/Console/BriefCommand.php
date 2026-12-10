<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\BriefService;
use Modules\Newsroom\Services\NewsroomService;

/**
 * php artisan newsroom:brief [--site=finance] [--day=2026-12-09] [--no-send]
 * The morning brief about yesterday for every site that has it on (Settings › Newsroom ›
 * Autopilot), shown on the site dashboard and sent to the owner's Telegram (07:10).
 */
class BriefCommand extends Command
{
    protected $signature = 'newsroom:brief
        {--site=* : Site ids (default: every site)}
        {--day= : The day the brief is about (Y-m-d), default yesterday}
        {--no-send : Do not send it on Telegram}';

    protected $description = 'Write the morning brief of each site';

    public function handle(): int
    {
        $only = (array) $this->option('site');
        $day = $this->option('day') ? CarbonImmutable::parse((string) $this->option('day')) : null;

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only, $day): void {
            // A site named in --site gets its brief even with the switch off.
            if ($only === [] && ! app(NewsroomService::class)->briefEnabled()) {
                return;
            }

            $brief = app(BriefService::class)->build($day);
            $sent = ! $this->option('no-send') && app(BriefService::class)->send($brief, $site);
            $this->components->info("{$site->name}: {$brief->headline}".($sent ? ' (sent on Telegram)' : ''));
        });

        return self::SUCCESS;
    }
}
