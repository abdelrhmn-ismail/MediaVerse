<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\EventService;
use Modules\Newsroom\Services\NewsroomService;

/**
 * php artisan newsroom:events [--site=finance] [--import]
 * Every 15 minutes: plans previews of coming events and news pieces of events that start now.
 * --import first reads the free calendars switched on for the site (daily).
 */
class EventsCommand extends Command
{
    protected $signature = 'newsroom:events
        {--site=* : Site ids (default: every site with the newsroom on)}
        {--import : Read the event calendars first (FRED, Finnhub)}';

    protected $description = 'Plan previews and news pieces of the event calendar';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only): void {
            if ($only === [] && ! app(NewsroomService::class)->isEnabled()) {
                return;
            }

            $events = app(EventService::class);
            $line = "{$site->name}: ";

            if ($this->option('import')) {
                $i = $events->import();
                $line .= "{$i['added']} events added, {$i['updated']} moved".($i['errors'] !== [] ? ' ('.implode('; ', $i['errors']).')' : '').' · ';
            }

            $p = $events->plan();
            $line .= "{$p['previews']} previews and {$p['results']} news pieces planned".($p['titles'] !== [] ? ' · '.implode(' | ', $p['titles']) : '');

            $this->components->info($line);
        });

        return self::SUCCESS;
    }
}
