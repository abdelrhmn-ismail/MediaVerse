<?php

declare(strict_types=1);

namespace Modules\Analytics\Console;

use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Modules\Analytics\Services\RollupService;

/**
 * Rebuilds daily stats from the raw visits. Runs hourly for today and yesterday.
 *
 *   php artisan analytics:rollup
 *   php artisan analytics:rollup --site=finance --days=30
 */
class RollupCommand extends Command
{
    protected $signature = 'analytics:rollup {--site= : Only this site} {--days=2 : How many days back, including today}';

    protected $description = 'Build daily analytics stats for every site and copy totals to the central database';

    public function handle(RollupService $rollup): int
    {
        $days = max(1, (int) $this->option('days'));
        $dates = collect(range(0, $days - 1))->map(fn (int $i) => CarbonImmutable::today()->subDays($i))->all();

        $sites = $rollup->rollupSites($dates, $this->option('site') ?: null);

        $this->components->info("Rolled up {$days} day(s) on {$sites} site(s).");

        return self::SUCCESS;
    }
}
