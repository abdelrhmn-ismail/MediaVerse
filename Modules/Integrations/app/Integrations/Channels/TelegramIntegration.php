<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Channels;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;
use Modules\Newsroom\Services\TelegramService;
use Throwable;

/**
 * The owner's Telegram bot (config('newsroom.telegram')): breaking alerts, articles waiting for
 * review with Approve / Reject buttons, the daily report and problem alerts, for every site.
 */
class TelegramIntegration extends Integration
{
    public const ALERTS = ['breaking', 'review', 'daily', 'brief', 'unusual', 'problems'];

    public function key(): string
    {
        return 'telegram';
    }

    public function label(): string
    {
        return __('integrations.telegram_integration.name');
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::Channels;
    }

    public function description(): string
    {
        return __('integrations.telegram_integration.description');
    }

    public function defaults(): array
    {
        return ['token' => null, 'chat_id' => null, 'alerts' => self::ALERTS];
    }

    public function secrets(): array
    {
        return ['token'];
    }

    public function fields(array $saved): array
    {
        return [
            $this->secret('token', __('integrations.telegram_integration.token'), $saved)
                ->helperText(new HtmlString(__('integrations.telegram_integration.token_help'))),
            TextInput::make('chat_id')
                ->label(__('integrations.telegram_integration.chat_id'))
                ->regex('/^-?\d{3,20}$/')
                ->helperText(__('integrations.telegram_integration.chat_id_help')),
            CheckboxList::make('alerts')
                ->label(__('integrations.telegram_integration.alerts'))
                ->options(array_combine(self::ALERTS, array_map(static fn (string $a): string => __('integrations.telegram_integration.alert.'.$a), self::ALERTS)))
                ->columns(2),
        ];
    }

    public function toConfig(array $values): array
    {
        return [
            'newsroom.telegram.token' => self::filled($values['token'] ?? null) ? (string) $values['token'] : null,
            'newsroom.telegram.chat_id' => self::filled($values['chat_id'] ?? null) ? (string) $values['chat_id'] : null,
            'newsroom.telegram.alerts' => array_values(array_intersect(self::ALERTS, (array) ($values['alerts'] ?? []))),
        ];
    }

    public function isConfigured(array $values): bool
    {
        return self::filled($values['token'] ?? null);
    }

    public function test(array $values): TestResult
    {
        foreach ($this->toConfig($values) as $key => $value) {
            config()->set($key, $value);
        }

        $telegram = app(TelegramService::class);

        try {
            $bot = (string) $telegram->call('getMe')->json('result.username');

            if (! self::filled($values['chat_id'] ?? null)) {
                // The chat id is in the last message someone sent to the bot.
                $chat = collect((array) $telegram->call('getUpdates', ['limit' => 20])->json('result', []))
                    ->map(fn (array $u): mixed => $u['message']['chat']['id'] ?? null)->filter()->last();

                return TestResult::fail($chat !== null
                    ? __('integrations.telegram_integration.chat_found', ['bot' => $bot, 'id' => $chat])
                    : __('integrations.telegram_integration.send_start', ['bot' => $bot]));
            }

            $telegram->call('sendMessage', ['chat_id' => (string) $values['chat_id'], 'text' => '✅ MediaVerse is connected. Alerts, reviews and the daily report will come here.']);
        } catch (Throwable $e) {
            return TestResult::fail($e->getMessage());
        }

        return TestResult::ok(__('integrations.telegram_integration.sent', ['bot' => $bot]));
    }
}
