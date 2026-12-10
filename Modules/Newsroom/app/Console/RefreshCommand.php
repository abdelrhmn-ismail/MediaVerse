<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Newsroom\Services\RefreshService;

/**
 * php artisan newsroom:refresh [--site=finance] [--limit=3]
 * Refreshes old articles that lost traffic or went out of date (daily; see RefreshService).
 */
class RefreshCommand extends Command
{
    protected $signature = 'newsroom:refresh
        {--site=* : Site ids (default: every site with the newsroom and refreshes on)}
        {--limit= : Most articles per site in this run (never more than the daily limit)}';

    protected $description = 'Refresh old articles that lost traffic or went out of date';

    public function handle(): int
    {
        $only = (array) $this->option('site');
        $limit = $this->option('limit') !== null ? max(1, (int) $this->option('limit')) : null;

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only, $limit): void {
            $newsroom = app(NewsroomService::class);

            if ($only === [] && (! $newsroom->isEnabled() || ! $newsroom->refreshEnabled())) {
                return;
            }

            $r = app(RefreshService::class)->run($limit);

            $this->components->info("{$site->name}: {$r['looked_at']} articles looked at, {$r['written']} refreshes waiting, {$r['applied']} applied, {$r['skipped']} left as they are, {$r['failed']} failed");
        });

        return self::SUCCESS;
    }
}
