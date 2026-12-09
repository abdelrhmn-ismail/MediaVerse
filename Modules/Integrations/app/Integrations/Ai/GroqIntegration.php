<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Ai;

class GroqIntegration extends AiProviderIntegration
{
    public function provider(): string
    {
        return 'groq';
    }

    public function label(): string
    {
        return 'Groq';
    }

    protected function url(): string
    {
        return 'https://api.groq.com/openai/v1';
    }

    protected function keyPage(): string
    {
        return 'https://console.groq.com/keys';
    }

    protected function defaultModels(): array
    {
        return ['openai/gpt-oss-120b', 'openai/gpt-oss-20b'];
    }

    protected function defaultDailyRequests(): int
    {
        return 1000;
    }

    protected function defaultDailyTokens(): int
    {
        return 200000;
    }

    public function isFree(): bool
    {
        return true;
    }

    protected function modelsHelp(): string
    {
        return 'Free plan: about 1,000 requests and 200,000 tokens a day per model (console.groq.com › Limits). Drag to sort; press Enter after each one.';
    }

    public function reportedLimits(): array
    {
        return ['requests' => 'day', 'tokens' => 'minute'];
    }

    public function usageNote(): string
    {
        return 'Groq reports with every answer how many requests are left today and how many tokens are left this minute. Full limits: console.groq.com › Settings › Limits.';
    }
}
