<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Ai;

class GeminiIntegration extends AiProviderIntegration
{
    public function provider(): string
    {
        return 'gemini';
    }

    public function label(): string
    {
        return 'Google Gemini';
    }

    protected function url(): string
    {
        return 'https://generativelanguage.googleapis.com/v1beta/openai';
    }

    protected function keyPage(): string
    {
        return 'https://aistudio.google.com/apikey';
    }

    protected function defaultModels(): array
    {
        return ['gemini-flash-lite-latest'];
    }

    protected function defaultDailyRequests(): int
    {
        return 400;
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
        return 'Flash-Lite has the biggest free allowance. Limits per project are shown in Google AI Studio.';
    }

    public function usageNote(): string
    {
        return 'Google does not report what is left through the API: the numbers are counted by MediaVerse. Exact figures per project: aistudio.google.com › Usage.';
    }
}
