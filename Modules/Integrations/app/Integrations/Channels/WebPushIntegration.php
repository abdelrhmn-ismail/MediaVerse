<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Channels;

use Filament\Forms\Components\TextInput;
use Minishlink\WebPush\VAPID;
use Modules\Distribution\Channels\WebPushSender;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;
use Throwable;

/**
 * VAPID keys for web push (breaking news alerts), one pair for the whole platform
 * (config('distribution.push')). Made with "Generate keys"; each site switches alerts on in
 * Settings › Distribution. New keys stop the alerts of every browser that subscribed before.
 */
class WebPushIntegration extends Integration
{
    public function key(): string
    {
        return 'web_push';
    }

    public function label(): string
    {
        return __('integrations.web_push_integration.name');
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::Channels;
    }

    public function description(): string
    {
        return __('integrations.web_push_integration.description');
    }

    public function defaults(): array
    {
        return ['public_key' => null, 'private_key' => null, 'subject' => null];
    }

    public function secrets(): array
    {
        return ['private_key'];
    }

    public function fields(array $saved): array
    {
        return [
            TextInput::make('public_key')
                ->label(__('integrations.web_push_integration.public_key'))
                ->maxLength(200)
                ->helperText(__('integrations.web_push_integration.public_key_help')),
            $this->secret('private_key', __('integrations.web_push_integration.private_key'), $saved),
            TextInput::make('subject')
                ->label(__('integrations.web_push_integration.subject'))
                ->placeholder('mailto:alerts@example.com')
                ->maxLength(200)
                ->regex('#^(mailto:\S+@\S+|https://\S+)$#')
                ->helperText(__('integrations.web_push_integration.subject_help')),
        ];
    }

    public function toConfig(array $values): array
    {
        return [
            'distribution.push.public_key' => self::filled($values['public_key'] ?? null) ? trim((string) $values['public_key']) : null,
            'distribution.push.private_key' => self::filled($values['private_key'] ?? null) ? trim((string) $values['private_key']) : null,
            'distribution.push.subject' => self::filled($values['subject'] ?? null) ? trim((string) $values['subject']) : null,
        ];
    }

    public function isConfigured(array $values): bool
    {
        return self::filled($values['public_key'] ?? null) && self::filled($values['private_key'] ?? null);
    }

    /** Checks that the keys are a valid VAPID pair (nothing is sent). */
    public function test(array $values): TestResult
    {
        foreach ($this->toConfig($values) as $key => $value) {
            config()->set($key, $value);
        }

        try {
            VAPID::validate([
                'subject' => WebPushSender::subject(),
                'publicKey' => (string) config('distribution.push.public_key'),
                'privateKey' => (string) config('distribution.push.private_key'),
            ]);
        } catch (Throwable $e) {
            return TestResult::fail($e->getMessage());
        }

        return TestResult::ok(__('integrations.web_push_integration.valid'));
    }

    /** @return array{public_key: string, private_key: string} a new key pair */
    public static function newKeys(): array
    {
        $keys = VAPID::createVapidKeys();

        return ['public_key' => $keys['publicKey'], 'private_key' => $keys['privateKey']];
    }
}
