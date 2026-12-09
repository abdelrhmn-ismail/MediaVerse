<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\DiscoveryService;
use Modules\Newsroom\Services\NewsroomService;

/**
 * Looks for the day's stories on every site with the newsroom on (or the sites given).
 * Scheduled every 30 minutes.
 */
class DiscoverCommand extends Command
{
    protected $signature = 'newsroom:discover {--site=* : Site ids (default: every site with the newsroom on)}';

    protected $description = 'Find the day\'s stories in each site\'s news feeds and Google Trends';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only): void {
            if ($only === [] && ! app(NewsroomService::class)->isEnabled()) {
                return;
            }

            $r = app(DiscoveryService::class)->discover();

            $this->components->info("{$site->name}: {$r['items']} items in {$r['stories']} stories · {$r['new']} new, {$r['updated']} updated, {$r['covered']} already covered, {$r['off_topic']} off-topic, {$r['dropped']} dropped".($r['rated'] ? '' : ' (not rated: no AI answered)'));
        });

        return self::SUCCESS;
    }
}
