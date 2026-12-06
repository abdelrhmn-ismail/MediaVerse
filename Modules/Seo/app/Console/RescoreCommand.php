<?php

declare(strict_types=1);

namespace Modules\Seo\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Seo\Services\SeoService;

/**
 * Recomputes the stored SEO score of every article (all sites, or one).
 */
class RescoreCommand extends Command
{
    protected $signature = 'seo:rescore {--site= : Only this site id}';

    protected $description = 'Recompute the SEO score of every article';

    public function handle(): int
    {
        $site = $this->option('site');

        tenancy()->runForMultiple($site ? [$site] : null, function (Tenant $tenant): void {
            $count = app(SeoService::class)->rescoreAll();
            $this->line("{$tenant->name}: {$count} articles scored.");
        });

        return self::SUCCESS;
    }
}
