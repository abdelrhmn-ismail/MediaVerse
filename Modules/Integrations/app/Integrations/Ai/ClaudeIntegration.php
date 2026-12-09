<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Ai;

class ClaudeIntegration extends AiProviderIntegration
{
    public function provider(): string
    {
        return 'claude';
    }

    public function label(): string
    {
        return 'Anthropic Claude';
    }

    protected function url(): string
    {
        return 'https://api.anthropic.com/v1';
    }

    protected function keyPage(): string
    {
        return 'https://console.anthropic.com/settings/keys';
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
        return 'For example claude-haiku-5-5. Paid per use.';
    }

    public function reportedLimits(): array
    {
        return ['requests' => 'minute', 'tokens' => 'minute'];
    }

    public function usageNote(): string
    {
        return 'Anthropic reports per-minute limits with every answer. Money spent: console.anthropic.com › Usage.';
    }
}
