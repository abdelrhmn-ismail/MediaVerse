<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Ai;

use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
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
        return 'Chain';
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::Ai;
    }

    public function description(): string
    {
        return 'The newsroom asks the first provider; when it is used up, rate limited or failing, the next one takes over. The test sends one tiny prompt through the chain.';
    }

    public function defaults(): array
    {
        return [
            'order' => ['groq', 'openrouter', 'gemini'],
            'cooldown_minutes' => 15,
            'timeout' => 180,
        ];
    }

    public function fields(array $saved): array
    {
        return [
            TagsInput::make('order')
                ->label('Order')
                ->reorderable()
                ->suggestions(self::PROVIDERS)
                ->nestedRecursiveRules(['in:'.implode(',', self::PROVIDERS)])
                ->required()
                ->helperText('Drag to sort. Names: '.implode(', ', self::PROVIDERS).'. A provider that is switched off or has no key is skipped.'),
            Grid::make(2)->schema([
                TextInput::make('cooldown_minutes')
                    ->label('Rest after an error (minutes)')
                    ->numeric()->minValue(1)->maxValue(1440)->required()
                    ->helperText('A wrong key rests a full day.'),
                TextInput::make('timeout')
                    ->label('Wait for one answer (seconds)')
                    ->numeric()->minValue(10)->maxValue(600)->required()
                    ->helperText('Long articles take a while on free plans.'),
            ]),
        ];
    }

    public function toConfig(array $values): array
    {
        return [
            'newsroom.order' => array_values(array_intersect(self::list($values['order'] ?? []), self::PROVIDERS)),
            'newsroom.cooldown_minutes' => (int) ($values['cooldown_minutes'] ?? 15),
            'newsroom.timeout' => (int) ($values['timeout'] ?? 180),
        ];
    }

    public function isConfigured(array $values): bool
    {
        return array_intersect(self::list($values['order'] ?? []), self::PROVIDERS) !== [];
    }

    public function test(array $values): TestResult
    {
        $result = app(AiService::class)->json('check', 'You check that the service works.', 'Return {"status":"ready"}', 300);

        return TestResult::ok($result->modelKey().' answered first ('.$result->reply->tokens().' tokens).');
    }
}
