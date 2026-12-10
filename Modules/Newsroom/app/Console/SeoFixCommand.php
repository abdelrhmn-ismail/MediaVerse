<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Newsroom\Services\SeoFixService;

/**
 * php artisan newsroom:seo-fix [--site=finance] [--limit=3]
 * The automatic SEO fixer for every site that has it on (Settings › Newsroom › Autopilot):
 * the weakest live articles get their SEO problems fixed (see SeoFixService).
 */
class SeoFixCommand extends Command
{
    protected $signature = 'newsroom:seo-fix
        {--site=* : Site ids (default: every site)}
        {--limit= : Articles per site (default: the site\'s number per day)}';

    protected $description = 'Fix the SEO problems of the weakest articles with the AI';

    public function handle(): int
    {
        $only = (array) $this->option('site');
        $limit = $this->option('limit') !== null ? (int) $this->option('limit') : null;

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only, $limit): void {
            // A site named in --site is fixed even with the switch off.
            if ($only === [] && ! app(NewsroomService::class)->seoFixEnabled()) {
                return;
            }

            $r = app(SeoFixService::class)->run($limit);
            $this->components->info("{$site->name}: {$r['looked_at']} looked at, {$r['written']} fixes written, {$r['applied']} applied, {$r['failed']} failed");
        });

        return self::SUCCESS;
    }
}
