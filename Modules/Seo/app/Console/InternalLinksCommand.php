<?php

declare(strict_types=1);

namespace Modules\Seo\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Seo\Services\InternalLinkService;

/**
 * php artisan seo:internal-links [--site=finance]
 * Re-reads the internal links of every article (weekly, and once after this feature arrives) and
 * prints how many live articles nothing links to.
 */
class InternalLinksCommand extends Command
{
    protected $signature = 'seo:internal-links {--site=* : Site ids (default: all)}';

    protected $description = 'Re-read the internal links between articles';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site): void {
            $links = app(InternalLinkService::class);
            $read = $links->reindexAll();
            $summary = $links->summary();

            $this->components->info("{$site->name}: {$read} articles read · {$summary['linked']} linked to · {$summary['orphans']} with no links pointing to them");
        });

        return self::SUCCESS;
    }
}
