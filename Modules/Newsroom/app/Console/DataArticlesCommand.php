<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\DataDeskService;
use Modules\Newsroom\Services\NewsroomService;

/**
 * php artisan newsroom:data-articles [--site=finance] [--report=market_close] [--force]
 * Every 20 minutes: writes the data articles that are due today (market close, crypto daily).
 * --force writes the given reports now, whatever the time (one a day still).
 */
class DataArticlesCommand extends Command
{
    protected $signature = 'newsroom:data-articles
        {--site=* : Site ids (default: every site with the newsroom on)}
        {--report=* : market_close, crypto_daily (default: the reports switched on for the site)}
        {--force : Write now, whatever the day and time}';

    protected $description = 'Write articles built from the site\'s market data';

    public function handle(): int
    {
        $only = (array) $this->option('site');
        $reports = (array) $this->option('report');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only, $reports): void {
            if ($only === [] && ! app(NewsroomService::class)->isEnabled()) {
                return;
            }

            $r = app(DataDeskService::class)->run(null, $reports === [] ? null : $reports, (bool) $this->option('force'));

            $line = "{$site->name}: ".count($r['written']).' written';
            foreach ($r['written'] as $title) {
                $line .= " · {$title}";
            }
            foreach ($r['failed'] as $key => $error) {
                $line .= " · {$key} failed: {$error}";
            }
            if ($this->output->isVerbose() || $reports !== []) {
                foreach ($r['skipped'] as $key => $why) {
                    $line .= " · {$key}: {$why}";
                }
            }

            $this->components->info($line);
        });

        return self::SUCCESS;
    }
}
