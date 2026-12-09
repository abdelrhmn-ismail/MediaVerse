<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Modules\Newsroom\Services\NewsroomService;
use Modules\Newsroom\Services\StyleLearningService;

/**
 * php artisan newsroom:learn-style [--site=finance]
 * Weekly: turns the editors' repeated changes to AI drafts into suggested style rules.
 */
class LearnStyleCommand extends Command
{
    protected $signature = 'newsroom:learn-style {--site=* : Site ids (default: every site with the newsroom on)}';

    protected $description = 'Suggest style rules from what editors change in AI drafts';

    public function handle(): int
    {
        $only = (array) $this->option('site');

        tenancy()->runForMultiple($only === [] ? null : $only, function (Tenant $site) use ($only): void {
            if ($only === [] && ! app(NewsroomService::class)->isEnabled()) {
                return;
            }

            $rules = app(StyleLearningService::class)->learn();
            $this->components->info("{$site->name}: ".count($rules).' rules suggested'.($rules !== [] ? ' · '.implode(' | ', $rules) : ''));
        });

        return self::SUCCESS;
    }
}
