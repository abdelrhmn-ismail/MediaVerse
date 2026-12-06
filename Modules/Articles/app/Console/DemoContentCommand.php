<?php

declare(strict_types=1);

namespace Modules\Articles\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Articles\Services\DemoContentService;

class DemoContentCommand extends Command
{
    protected $signature = 'articles:demo {site : Site id, e.g. finance} {--count=40}';

    protected $description = 'Generate demo authors, tags and articles for a site (local development only)';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Not available in production.');

            return self::FAILURE;
        }

        $site = Tenant::find($this->argument('site'));

        if ($site === null) {
            $this->error('Unknown site.');

            return self::FAILURE;
        }

        $created = $site->run(fn () => app(DemoContentService::class)->generate($site->niche->value, (int) $this->option('count')));

        $this->info("Created {$created} demo articles on {$site->name}.");

        return self::SUCCESS;
    }
}
