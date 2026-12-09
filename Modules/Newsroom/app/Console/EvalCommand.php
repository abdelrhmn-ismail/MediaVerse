<?php

declare(strict_types=1);

namespace Modules\Newsroom\Console;

use Illuminate\Console\Command;
use Modules\Newsroom\Services\EvalService;

/**
 * php artisan newsroom:eval --site=finance [--limit=5]
 * Writes the site's eval topics with the current prompts, scores them and compares with the last
 * run of the previous prompt version. Uses real AI calls (the free allowance): run it by hand
 * after changing a prompt. Fails (exit 1) when the score dropped.
 */
class EvalCommand extends Command
{
    protected $signature = 'newsroom:eval
        {--site= : Site id}
        {--limit=5 : Topics to write}';

    protected $description = 'Score the AI writer on the eval set';

    public function handle(): int
    {
        $site = (string) $this->option('site');

        if ($site === '') {
            $this->components->error('Give a site: --site=finance');

            return self::FAILURE;
        }

        $result = null;

        tenancy()->find($site)?->run(function () use (&$result): void {
            $result = app(EvalService::class)->run(max(1, (int) $this->option('limit')));
        });

        if ($result === null) {
            $this->components->error("No site {$site}.");

            return self::FAILURE;
        }

        foreach ($result['results'] as $row) {
            $this->line(sprintf('%3d  %s%s', $row['score'], $row['topic'], $row['error'] ? '  ('.$row['error'].')' : ''));
        }

        $this->components->info("Prompt {$result['version']}: average {$result['score']}".($result['previous'] !== null ? " (previous version: {$result['previous']})" : ''));

        if ($result['previous'] !== null && $result['score'] < $result['previous']) {
            $this->components->error('The score dropped: keep the old prompt.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
