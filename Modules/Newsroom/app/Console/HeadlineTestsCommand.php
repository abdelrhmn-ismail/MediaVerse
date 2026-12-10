<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\HeadlineTestService;

/**
 * php artisan newsroom:headline-tests [--site=finance]
 * The daily turn of the headline tests (see HeadlineTestService). Runs on every site with a test
 * running; new tests start only where tests are switched on.
 */
class HeadlineTestsCommand extends Command
{
    protected $signature = 'newsroom:headline-tests
        {--site=* : Site ids (default: every site)}';

    protected $description = 'Switch, record and decide the headline tests';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site): void {
            $r = app(HeadlineTestService::class)->run();

            $this->components->info("{$site->name}: {$r['switched']} switched, {$r['decided']} decided, {$r['stopped']} stopped, {$r['started']} started");
        });

        return self::SUCCESS;
    }
}
