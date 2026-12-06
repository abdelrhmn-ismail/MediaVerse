<?php

declare(strict_types=1);

namespace Modules\Articles\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Articles\Services\ArticleService;

/**
 * Publishes scheduled articles whose time has come, on every site. Runs every minute.
 */
class PublishScheduledArticlesCommand extends Command
{
    protected $signature = 'articles:publish-scheduled';

    protected $description = 'Publish scheduled articles that are due, on every site';

    public function handle(): int
    {
        tenancy()->runForMultiple(null, function (Tenant $site): void {
            $count = app(ArticleService::class)->publishDueScheduled();

            if ($count > 0) {
                $this->components->info("{$site->name}: published {$count} article(s).");
            }
        });

        return self::SUCCESS;
    }
}
