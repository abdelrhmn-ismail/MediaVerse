<?php

declare(strict_types=1);

namespace Modules\Markets\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Markets\Services\MarketService;

/**
 * Fetches the latest prices on every active site that has markets turned on.
 * Scheduled every markets.refresh_minutes (15 by default; Integrations › Market data).
 *
 *   php artisan markets:refresh
 *   php artisan markets:refresh --site=finance
 */
class RefreshMarketsCommand extends Command
{
    protected $signature = 'markets:refresh {--site= : Only this site}';

    protected $description = 'Refresh market prices on every site that has markets turned on';

    public function handle(): int
    {
        $site = $this->option('site') ?: null;
        $sites = 0;

        tenancy()->runForMultiple($site ? [$site] : null, function (Tenant $tenant) use (&$sites): void {
            $markets = app(MarketService::class);

            if (! $tenant->isActive() || ! $markets->isEnabled()) {
                return;
            }

            $count = $markets->refresh();
            $sites++;

            $this->components->twoColumnDetail($tenant->name, "{$count} price(s) updated");
        });

        $this->components->info("Markets refreshed on {$sites} site(s).");

        return self::SUCCESS;
    }
}
