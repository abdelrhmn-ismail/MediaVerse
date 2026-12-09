<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Ai;

use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;
use Modules\Newsroom\Ai\AiClientFactory;
use Modules\Newsroom\Services\AiService;

/**
 * One AI provider of the newsroom chain (config('newsroom.providers.{name}')). All of them speak
 * the OpenAI "chat completions" format, so only the address, key and models differ.
 */
abstract class AiProviderIntegration extends Integration
{
    /** Provider name in config('newsroom.providers') and in the chain order. */
    abstract public function provider(): string;

    abstract protected function url(): string;

    /** Where the owner creates a key. */
    abstract protected function keyPage(): string;

    /** @return list<string> */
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
        return true;
    }

    /**
     * What the provider reports about what is left, with every answer: the period of its
     * request and token limits ("day", "minute"), or [] when it reports nothing.
     *
     * @return array{requests?: string, tokens?: string}
     */
    public function reportedLimits(): array
    {
        return [];
    }

    /** One line under the usage table: what the provider reports and where to see the rest. */
    public function usageNote(): string
    {
        return __('integrations.ai_provider_integration.usageNote');
    }

    /** Hint shown under the models field. */
    protected function modelsHelp(): string
    {
        return __('integrations.ai_provider_integration.models_help');
    }

    public function key(): string
    {
        return 'ai_'.$this->provider();
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::Ai;
    }

    public function defaults(): array
    {
        return [
            'enabled' => $this->isFree(),
            'api_key' => null,
            'models' => $this->defaultModels(),
            'daily_requests' => $this->defaultDailyRequests(),
            'daily_tokens' => $this->defaultDailyTokens(),
            'url' => $this->url(),
        ];
    }

    public function secrets(): array
    {
        return ['api_key'];
    }

    public function fields(array $saved): array
    {
        return [
            Toggle::make('enabled')
                ->label(__('integrations.ai_provider_integration.use_provider'))
                ->helperText($this->isFree() ? __('integrations.ai_provider_integration.free_plan') : __('integrations.ai_provider_integration.paid_plan')),
            $this->secret('api_key', __('integrations.common.api_key'), $saved)
                ->helperText(new HtmlString(e(__('integrations.ai_provider_integration.create_key')).' <a href="'.e($this->keyPage()).'" target="_blank" rel="noopener" style="text-decoration:underline">'.e(parse_url($this->keyPage(), PHP_URL_HOST).parse_url($this->keyPage(), PHP_URL_PATH)).'</a>.')),
            TagsInput::make('models')
                ->label(__('integrations.ai_provider_integration.models'))
                ->reorderable()
                ->placeholder(__('integrations.ai_provider_integration.add_model'))
                ->helperText($this->modelsHelp()),
            Grid::make(2)->schema([
                TextInput::make('daily_requests')
                    ->label(__('integrations.ai_provider_integration.requests_day_per_model'))
                    ->numeric()->minValue(0)->maxValue(1_000_000)->required()
                    ->helperText(__('integrations.ai_provider_integration.free_allowance_chain_moves_before_used')),
                TextInput::make('daily_tokens')
                    ->label(__('integrations.ai_provider_integration.tokens_day_per_model'))
                    ->numeric()->minValue(0)->maxValue(100_000_000)->required()
                    ->helperText(__('integrations.ai_provider_integration.t_0_not_counted')),
            ]),
            TextInput::make('url')
                ->label(__('integrations.ai_provider_integration.api_address'))
                ->url()->required()->maxLength(255)
                ->helperText(__('integrations.ai_provider_integration.only_change_if_provider_moves_api')),
        ];
    }

    public function toConfig(array $values): array
    {
        $base = 'newsroom.providers.'.$this->provider();

        return [
            "{$base}.key" => ($values['enabled'] ?? false) && self::filled($values['api_key'] ?? null) ? (string) $values['api_key'] : null,
            "{$base}.models" => self::list($values['models'] ?? []),
            "{$base}.daily_requests" => (int) ($values['daily_requests'] ?? 0),
            "{$base}.daily_tokens" => (int) ($values['daily_tokens'] ?? 0),
            "{$base}.url" => (string) ($values['url'] ?? $this->url()),
        ];
    }

    public function isConfigured(array $values): bool
    {
        return self::filled($values['api_key'] ?? null) && self::list($values['models'] ?? []) !== [];
    }

    public function isOff(array $values): bool
    {
        return ! ($values['enabled'] ?? false);
    }

    public function test(array $values): TestResult
    {
        $model = self::list($values['models'] ?? [])[0];

        $client = app(AiClientFactory::class)->make($this->provider(), [
            'url' => (string) $values['url'],
            'key' => (string) $values['api_key'],
            'max_tokens_field' => (string) config('newsroom.providers.'.$this->provider().'.max_tokens_field', 'max_tokens'),
        ]);

        // Reasoning models think before they answer, so give them room.
        $reply = $client->chat($model, [['role' => 'user', 'content' => 'Reply with the single word OK.']], 400, false);

        app(AiService::class)->recordUse($this->provider(), $model, $reply);

        return TestResult::ok("{$model} answered \"".mb_substr(trim($reply->content), 0, 40)."\" ({$reply->tokens()} tokens).");
    }
}
