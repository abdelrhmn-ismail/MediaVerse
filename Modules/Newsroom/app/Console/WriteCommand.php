<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\DeskService;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Newsroom\Services\ReviewService;

/**
 * php artisan newsroom:write [--site=finance] [--limit=2]
 * Writes the planned stories whose publish time is near (every five minutes; see DeskService).
 */
class WriteCommand extends Command
{
    protected $signature = 'newsroom:write
        {--site=* : Site ids (default: every site with the newsroom on)}
        {--limit=2 : Most articles per site in one run}';

    protected $description = 'Write the planned stories whose publish time is near';

    public function handle(): int
    {
        $only = (array) $this->option('site');
        $limit = max(1, (int) $this->option('limit'));

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only, $limit): void {
            if ($only === [] && ! app(NewsroomService::class)->isEnabled()) {
                return;
            }

            // Articles approved, changed or rejected outside the review queue count for trust too.
            app(ReviewService::class)->recordOutcomes();

            $r = app(DeskService::class)->writeDue($limit);

            $this->components->info("{$site->name}: {$r['written']} written, {$r['held']} held for a person, {$r['failed']} failed"
                .($r['waiting_for_ai'] ? ' · no AI answered, the rest waits for the next run' : '')
                .($r['titles'] !== [] ? ' · '.implode(' | ', $r['titles']) : ''));
        });

        return self::SUCCESS;
    }
}
