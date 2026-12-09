<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\FollowUpService;
use Modules\Newsroom\Services\NewsroomService;

/**
 * php artisan newsroom:follow-up [--site=finance] [--limit=3]
 * Proposes updates to recently published articles whose story kept moving (hourly; see FollowUpService).
 */
class FollowUpCommand extends Command
{
    protected $signature = 'newsroom:follow-up
        {--site=* : Site ids (default: every site with the newsroom on)}
        {--limit=3 : Most stories looked at per site in one run}';

    protected $description = 'Propose updates to recently published articles whose story has new reporting';

    public function handle(): int
    {
        $only = (array) $this->option('site');
        $limit = max(1, (int) $this->option('limit'));

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only, $limit): void {
            if ($only === [] && ! app(NewsroomService::class)->isEnabled()) {
                return;
            }

            $r = app(FollowUpService::class)->proposeUpdates($limit);

            $this->components->info("{$site->name}: {$r['checked']} stories with new reporting looked at, {$r['proposed']} updates proposed");
        });

        return self::SUCCESS;
    }
}
