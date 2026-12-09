<?php

declare(strict_types=1);

namespace Modules\Seo\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Seo\Services\SearchConsoleService;
use Throwable;

/**
 * php artisan seo:search-console [--site=finance]
 * Copies each site's Google Search Console data (daily; see SearchConsoleService).
 */
class SearchConsoleCommand extends Command
{
    protected $signature = 'seo:search-console {--site=* : Site ids (default: every site)}';

    protected $description = 'Copy clicks, queries and index status from Google Search Console';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site): void {
            $console = app(SearchConsoleService::class);

            if (! $console->isConfigured()) {
                $this->components->warn("{$site->name}: Search Console is not set up (Integrations › SEO).");

                return;
            }

            try {
                $r = $console->sync();
                $this->components->info("{$site->name}: {$r['pages']} page rows, {$r['queries']} queries, {$r['inspected']} articles inspected");
            } catch (Throwable $e) {
                $this->components->error("{$site->name}: {$e->getMessage()}");
            }
        });

        return self::SUCCESS;
    }
}
