<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\RuleService;

/**
 * php artisan newsroom:rules [--site=finance]
 * One look at every active rule of each site (every 15 minutes; see RuleService). Rules work
 * whether or not the AI newsroom is on; only "Refresh" and "Plan a story" use it.
 */
class RulesCommand extends Command
{
    protected $signature = 'newsroom:rules
        {--site=* : Site ids (default: every site)}';

    protected $description = 'Run the sites\' rules ("when this happens, do that")';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site): void {
            $r = app(RuleService::class)->run();

            if ($r['rules'] > 0) {
                $this->components->info("{$site->name}: {$r['rules']} rules looked at, {$r['fired']} fired, {$r['failed']} failed");
            }
        });

        return self::SUCCESS;
    }
}
