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
        return __('integrations.open_router_integration.models_help');
    }

    public function usageNote(): string
    {
        return __('integrations.open_router_integration.usageNote');
    }
}
