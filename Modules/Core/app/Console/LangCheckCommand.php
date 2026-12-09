<?php

declare(strict_types=1);

namespace Modules\Core\Console;

use Illuminate\Console\Command;
use Modules\Core\Services\TranslationCheckService;

/**
 * php artisan lang:check
 * Lists missing or extra translation keys per admin language, changed :placeholders,
 * keys used in code that do not exist, and English text written directly in admin code.
 * Exits with 1 when something is wrong, so it can run in CI.
 */
class LangCheckCommand extends Command
{
    protected $signature = 'lang:check';

    protected $description = 'Check the admin translations: same keys in every language, no unknown keys, no direct text';

    public function handle(TranslationCheckService $checker): int
    {
        $result = $checker->check();

        foreach (['missing' => 'Missing keys', 'extra' => 'Keys not in English', 'placeholders' => 'Different :placeholders'] as $part => $title) {
            foreach ($result[$part] as $locale => $keys) {
                $this->list("{$title} ({$locale})", $keys);
            }
        }

        $this->list('Keys used in code that do not exist', $result['unknown']);
        $this->list('Text written directly in admin code', $result['literals']);

        if ($checker->hasProblems($result)) {
            $this->error('Translations need work.');

            return self::FAILURE;
        }

        $this->info('All translations are complete.');

        return self::SUCCESS;
    }

    /** @param  list<string>  $lines */
    protected function list(string $title, array $lines): void
    {
        if ($lines === []) {
            return;
        }

        $this->warn($title.': '.count($lines));

        foreach ($lines as $line) {
            $this->line('  '.$line);
        }
    }
}
