<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Newsroom\Services\PlannerService;

/**
 * php artisan newsroom:plan [--site=finance] [--whole-day]
 * Fills the next round of today's plan from the found stories (hourly; see PlannerService).
 */
class PlanCommand extends Command
{
    protected $signature = 'newsroom:plan
        {--site=* : Site ids (default: every site with the newsroom on)}
        {--whole-day : Plan up to the day\'s maximum now instead of the next round}';

    protected $description = 'Plan today\'s articles from the stories the newsroom found';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only): void {
            if ($only === [] && ! app(NewsroomService::class)->isEnabled()) {
                return;
            }

            $r = app(PlannerService::class)->plan((bool) $this->option('whole-day'));

            $this->components->info("{$site->name}: {$r['planned']} planned".($r['by_ai'] ? ' by the AI editor' : ' by score (no AI answered)')
                ." · {$r['total']} of {$r['max']} today (due by now: {$r['target']})"
                .($r['allowance'] !== null ? " · AI allowance: about {$r['allowance']} articles" : '')
                .($r['new_categories'] !== [] ? ' · new categories: '.implode(', ', $r['new_categories']) : '')
                .($r['reason'] !== null ? " · {$r['reason']}" : ''));
        });

        return self::SUCCESS;
    }
}
