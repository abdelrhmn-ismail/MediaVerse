<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Newsroom\Services\OpportunityService;

/**
 * php artisan newsroom:opportunities [--site=finance]
 * New articles and sections from the site's Google searches (daily; see OpportunityService).
 */
class OpportunitiesCommand extends Command
{
    protected $signature = 'newsroom:opportunities
        {--site=* : Site ids (default: every site with the newsroom and search opportunities on)}';

    protected $description = 'Plan articles and add sections for the Google searches the site does not answer well yet';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only): void {
            $newsroom = app(NewsroomService::class);

            if ($only === [] && (! $newsroom->isEnabled() || ! $newsroom->searchEnabled())) {
                return;
            }

            $r = app(OpportunityService::class)->run();

            $this->components->info("{$site->name}: {$r['planned']} articles planned from searches, {$r['sections']} sections written");
        });

        return self::SUCCESS;
    }
}
