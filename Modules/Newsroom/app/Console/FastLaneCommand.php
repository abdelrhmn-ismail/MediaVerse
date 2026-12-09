<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\FastLaneService;
use Modules\Newsroom\Services\FollowUpService;
use Modules\Newsroom\Services\NewsroomService;

/**
 * php artisan newsroom:fast-lane [--site=finance]
 * Every five minutes: writes rising stories at once, updates "Developing" articles with new
 * reporting, and ends "Developing" after 12 hours (see FastLaneService).
 */
class FastLaneCommand extends Command
{
    protected $signature = 'newsroom:fast-lane
        {--site=* : Site ids (default: every site with the newsroom on)}';

    protected $description = 'Write rising stories now and keep developing articles up to date';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only): void {
            if ($only === [] && ! app(NewsroomService::class)->isEnabled()) {
                return;
            }

            $lane = app(FastLaneService::class);
            $r = $lane->run();
            $u = app(FollowUpService::class)->proposeUpdates(3, null, true);
            $ended = $lane->endDeveloping();

            $this->components->info("{$site->name}: {$r['written']} breaking written, {$r['held']} held, {$r['failed']} failed"
                ." · developing: {$u['checked']} looked at, {$u['proposed']} updates ({$u['applied']} added), {$ended} no longer developing"
                .($r['titles'] !== [] ? ' · '.implode(' | ', $r['titles']) : ''));
        });

        return self::SUCCESS;
    }
}
