<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Ai;

class OpenRouterIntegration extends AiProviderIntegration
{
    public function provider(): string
    {
        return 'openrouter';
    }

    public function label(): string
    {
        return 'OpenRouter';
    }

    protected function url(): string
    {
        return 'https://openrouter.ai/api/v1';
    }

    protected function keyPage(): string
    {
        return 'https://openrouter.ai/settings/keys';
    }

    protected function defaultModels(): array
    {
        return [];
    }

    protected function defaultDailyRequests(): int
    {
        return 50;
    }

    protected function defaultDailyTokens(): int
    {
        return 0;
    }

    public function isFree(): bool
    {
        return true;
    }

    protected function modelsHelp(): string
    {
        return 'Free models end in ":free" (openrouter.ai/models?max_price=0). 50 requests a day in all, 1,000 after a one-time $10 credit.';
    }

    public function usageNote(): string
    {
        return 'OpenRouter counts free-model requests per account (all models together). Credits used and left come from your OpenRouter account.';
    }
}
