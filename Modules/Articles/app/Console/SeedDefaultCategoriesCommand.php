<?php

declare(strict_types=1);

namespace Modules\Articles\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Articles\Services\CategoryService;

/**
 * Creates the niche's default categories on sites that have none yet.
 *
 *   php artisan articles:seed-defaults          # every site
 *   php artisan articles:seed-defaults finance  # one site
 */
class SeedDefaultCategoriesCommand extends Command
{
    protected $signature = 'articles:seed-defaults {site? : Site id}';

    protected $description = "Create the default categories for a site's niche (only on sites without categories)";

    public function handle(): int
    {
        $sites = $this->argument('site')
            ? Tenant::query()->whereKey($this->argument('site'))->get()
            : Tenant::all();

        if ($sites->isEmpty()) {
            $this->components->error('No matching site.');

            return self::FAILURE;
        }

        foreach ($sites as $site) {
            $count = (int) $site->run(fn () => app(CategoryService::class)->seedDefaultsForNiche($site->niche));
            $this->components->info("{$site->name}: ".($count > 0 ? "{$count} categories created." : 'already has categories, skipped.'));
        }

        return self::SUCCESS;
    }
}
