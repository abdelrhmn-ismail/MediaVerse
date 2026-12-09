<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Ai;

class OpenAiIntegration extends AiProviderIntegration
{
    public function provider(): string
    {
        return 'openai';
    }

    public function label(): string
    {
        return 'OpenAI (ChatGPT)';
    }

    protected function url(): string
    {
        return 'https://api.openai.com/v1';
    }

    protected function keyPage(): string
    {
        return 'https://platform.openai.com/api-keys';
    }

    protected function defaultModels(): array
    {
        return [];
    }

    protected function defaultDailyRequests(): int
    {
        return 0;
    }

    protected function defaultDailyTokens(): int
    {
        return 0;
    }

    public function isFree(): bool
    {
        return false;
    }

    protected function modelsHelp(): string
    {
        return __('integrations.open_ai_integration.models_help');
    }

    public function reportedLimits(): array
    {
        return ['requests' => 'minute', 'tokens' => 'minute'];
    }

    public function usageNote(): string
    {
        return __('integrations.open_ai_integration.usageNote');
    }
}
