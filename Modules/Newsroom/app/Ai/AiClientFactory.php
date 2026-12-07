<?php

declare(strict_types=1);

namespace Modules\Newsroom\Ai;

/**
 * Builds the client of a provider from config('newsroom.providers.{name}').
 * Tests swap this class for one that returns fake clients.
 */
class AiClientFactory
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function make(string $provider, array $config): AiClient
    {
        return new OpenAiCompatibleClient(
            url: (string) $config['url'],
            key: (string) $config['key'],
            timeout: (int) config('newsroom.timeout', 180),
            maxTokensField: (string) ($config['max_tokens_field'] ?? 'max_tokens'),
        );
    }
}
