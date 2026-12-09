<?php

declare(strict_types=1);

namespace Modules\Integrations\Console;

use Illuminate\Console\Command;
use Modules\Integrations\Services\IntegrationService;

/**
 * One-time move: copies the outside services' keys that are still in .env (from before the
 * Integrations pages existed) into the admin, then lists the .env lines that can be deleted.
 * Values already saved in the admin are not overwritten unless --force is given.
 */
class ImportEnvCommand extends Command
{
    protected $signature = 'integrations:import-env {--force : Overwrite values already saved in the admin}';

    protected $description = 'Copy the old .env keys (R2, AI providers, Twelve Data) into the Integrations pages';

    /** integration key => [field => .env name] */
    protected const MAP = [
        'storage_r2' => [
            'access_key_id' => 'R2_ACCESS_KEY_ID',
            'secret_access_key' => 'R2_SECRET_ACCESS_KEY',
            'bucket' => 'R2_BUCKET',
            'endpoint' => 'R2_ENDPOINT',
            'public_url' => 'R2_PUBLIC_URL',
            'use_for_media' => 'MEDIA_DISK',
        ],
        'ai_chain' => ['order' => 'NEWSROOM_AI_ORDER'],
        'ai_groq' => ['api_key' => 'GROQ_API_KEY', 'models' => 'GROQ_MODELS'],
        'ai_openrouter' => ['api_key' => 'OPENROUTER_API_KEY', 'models' => 'OPENROUTER_MODELS'],
        'ai_gemini' => ['api_key' => 'GEMINI_API_KEY', 'models' => 'GEMINI_MODELS'],
        'ai_openai' => ['api_key' => 'OPENAI_API_KEY', 'models' => 'OPENAI_MODELS'],
        'markets' => ['api_key' => 'TWELVEDATA_API_KEY', 'provider' => 'MARKETS_PROVIDER'],
    ];

    public function handle(IntegrationService $integrations): int
    {
        $found = [];

        foreach (self::MAP as $key => $fields) {
            $input = [];

            foreach ($fields as $field => $name) {
                $value = env($name);

                if ($value === null || $value === '') {
                    continue;
                }

                $found[] = $name;
                $input[$field] = match ($field) {
                    'use_for_media' => $value === 'r2',
                    'order', 'models' => array_values(array_filter(array_map('trim', explode(',', (string) $value)))),
                    default => (string) $value,
                };
            }

            if ($input === []) {
                continue;
            }

            if ($integrations->saved($key) !== [] && ! $this->option('force')) {
                $this->components->warn($integrations->get($key)->label().': already set in the admin, skipped (use --force to overwrite).');

                continue;
            }

            $integrations->save($key, $input);
            $this->components->info($integrations->get($key)->label().': imported '.implode(', ', array_keys($input)).'.');
        }

        if ($found === []) {
            $this->components->info('No old keys found in .env. Nothing to import.');

            return self::SUCCESS;
        }

        $integrations->restartWorkers();
        $this->newLine();
        $this->line('Check each page in the admin (Integrations › Overview › Test all), then delete these lines from .env:');
        $this->line('  '.implode("\n  ", array_unique($found)));

        return self::SUCCESS;
    }
}
