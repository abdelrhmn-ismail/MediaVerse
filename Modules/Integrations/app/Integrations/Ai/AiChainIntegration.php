<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Ai;

use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;
use Modules\Newsroom\Services\AiService;

/**
 * The order of the AI chain and how long a provider rests after an error.
 */
class AiChainIntegration extends Integration
{
    /** Providers that can be put in the chain (each has its own tab). */
    public const PROVIDERS = ['groq', 'openrouter', 'gemini', 'openai', 'claude'];

    public function key(): string
    {
        return 'ai_chain';
    }

    public function label(): string
    {
        return __('integrations.ai_chain_integration.name');
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::Ai;
    }

    public function description(): string
    {
        return __('integrations.ai_chain_integration.description');
    }

    public function defaults(): array
    {
        return [
            'order' => ['groq', 'openrouter', 'gemini'],
            'paused' => false,
            'cooldown_minutes' => 15,
            'timeout' => 180,
        ];
    }

    public function fields(array $saved): array
    {
        return [
            Toggle::make('paused')
                ->label(__('integrations.ai_chain_integration.paused'))
                ->helperText(__('integrations.ai_chain_integration.paused_help')),
            TagsInput::make('order')
                ->label(__('integrations.ai_chain_integration.order'))
                ->reorderable()
                ->suggestions(self::PROVIDERS)
                ->nestedRecursiveRules(['in:'.implode(',', self::PROVIDERS)])
                ->required()
                ->helperText(__('integrations.ai_chain_integration.order_help', ['names' => implode(', ', self::PROVIDERS)])),
            Grid::make(2)->schema([
                TextInput::make('cooldown_minutes')
                    ->label(__('integrations.ai_chain_integration.rest_after_error_minutes'))
                    ->numeric()->minValue(1)->maxValue(1440)->required()
                    ->helperText(__('integrations.ai_chain_integration.wrong_key_rests_full_day')),
                TextInput::make('timeout')
                    ->label(__('integrations.ai_chain_integration.wait_one_answer_seconds'))
                    ->numeric()->minValue(10)->maxValue(600)->required()
                    ->helperText(__('integrations.ai_chain_integration.long_articles_take_while_free_plans')),
            ]),
        ];
    }

    public function toConfig(array $values): array
    {
        return [
            'newsroom.order' => array_values(array_intersect(self::list($values['order'] ?? []), self::PROVIDERS)),
            'newsroom.cooldown_minutes' => (int) ($values['cooldown_minutes'] ?? 15),
            'newsroom.timeout' => (int) ($values['timeout'] ?? 180),
            'newsroom.paused' => (bool) ($values['paused'] ?? false),
        ];
    }

    public function isConfigured(array $values): bool
    {
        return array_intersect(self::list($values['order'] ?? []), self::PROVIDERS) !== [];
    }

    public function test(array $values): TestResult
    {
        $result = app(AiService::class)->json('check', 'You check that the service works.', 'Return {"status":"ready"}', 300);

        return TestResult::ok(__('integrations.ai_chain_integration.test_ok', ['model' => $result->modelKey(), 'tokens' => $result->reply->tokens()]));
    }
}
