<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Email;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Mail;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;

/**
 * How the platform sends email: SMTP, Resend or Postmark (config/mail.php, config/services.php).
 * "Log only" writes emails to the log instead of sending them.
 */
class MailIntegration extends Integration
{
    public const MAILERS = [
        'log' => 'Log only (nothing is sent)',
        'smtp' => 'SMTP (any email provider)',
        'resend' => 'Resend',
        'postmark' => 'Postmark',
    ];

    public function key(): string
    {
        return 'mail';
    }

    public function label(): string
    {
        return __('integrations.mail_integration.name');
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::Email;
    }

    public function description(): string
    {
        return __('integrations.mail_integration.description');
    }

    public function defaults(): array
    {
        return [
            'mailer' => 'log',
            'host' => null,
            'port' => 587,
            'scheme' => null,
            'username' => null,
            'password' => null,
            'api_key' => null,
            'from_address' => null,
            'from_name' => 'MediaVerse',
        ];
    }

    public function secrets(): array
    {
        return ['password', 'api_key'];
    }

    public function fields(array $saved): array
    {
        $is = static fn (string ...$mailers): \Closure => static fn (Get $get): bool => in_array($get('mailer'), $mailers, true);

        return [
            Select::make('mailer')->label(__('integrations.mail_integration.send'))->options(collect(self::MAILERS)->map(fn (string $label, string $key): string => trans()->has('integrations.mail_integration.mailers.'.$key) ? __('integrations.mail_integration.mailers.'.$key) : $label)->all())->required()->native(false)->live(),
            Grid::make(2)->visible($is('smtp'))->schema([
                TextInput::make('host')->label(__('integrations.mail_integration.smtp_host'))->maxLength(255)->placeholder(__('integrations.mail_integration.smtp_example_com')),
                TextInput::make('port')->label(__('integrations.mail_integration.port'))->numeric()->minValue(1)->maxValue(65535),
                Select::make('scheme')->label(__('integrations.mail_integration.encryption'))->options(['smtp' => 'STARTTLS (port 587)', 'smtps' => 'SSL/TLS (port 465)'])->placeholder(__('integrations.mail_integration.automatic')),
                TextInput::make('username')->label(__('integrations.mail_integration.username'))->maxLength(255),
                $this->secret('password', __('integrations.common.password'), $saved),
            ]),
            $this->secret('api_key', __('integrations.common.api_key'), $saved)->visible($is('resend', 'postmark')),
            Grid::make(2)->schema([
                TextInput::make('from_address')->label(__('integrations.mail_integration.address'))->email()->maxLength(255)->placeholder(__('integrations.mail_integration.news_example_com')),
                TextInput::make('from_name')->label(__('integrations.mail_integration.name'))->maxLength(100),
            ]),
        ];
    }

    public function toConfig(array $values): array
    {
        $mailer = array_key_exists((string) ($values['mailer'] ?? ''), self::MAILERS) ? (string) $values['mailer'] : 'log';

        return [
            'mail.default' => $this->isConfigured($values) ? $mailer : 'log',
            'mail.mailers.smtp.host' => $values['host'] ?: null,
            'mail.mailers.smtp.port' => (int) ($values['port'] ?: 587),
            'mail.mailers.smtp.scheme' => $values['scheme'] ?: null,
            'mail.mailers.smtp.username' => $values['username'] ?: null,
            'mail.mailers.smtp.password' => $values['password'] ?: null,
            'services.resend.key' => $mailer === 'resend' ? ($values['api_key'] ?: null) : config('services.resend.key'),
            'services.postmark.key' => $mailer === 'postmark' ? ($values['api_key'] ?: null) : config('services.postmark.key'),
            'mail.from.address' => $values['from_address'] ?: config('mail.from.address'),
            'mail.from.name' => $values['from_name'] ?: config('mail.from.name'),
        ];
    }

    public function isConfigured(array $values): bool
    {
        if (! self::filled($values['from_address'] ?? null)) {
            return false;
        }

        return match ($values['mailer'] ?? 'log') {
            'smtp' => self::filled($values['host'] ?? null),
            'resend', 'postmark' => self::filled($values['api_key'] ?? null),
            default => false,
        };
    }

    public function isOff(array $values): bool
    {
        return ($values['mailer'] ?? 'log') === 'log';
    }

    public function test(array $values): TestResult
    {
        $to = (string) auth()->user()?->email;

        if ($to === '') {
            return TestResult::fail(__('integrations.mail_integration.sign_in'));
        }

        foreach ($this->toConfig($values) as $key => $value) {
            config()->set($key, $value);
        }

        $mailer = (string) config('mail.default');
        Mail::purge($mailer);

        Mail::mailer($mailer)->raw('This is a test email from MediaVerse. Email sending works.', function ($message) use ($to): void {
            $message->to($to)->subject('MediaVerse test email');
        });

        return TestResult::ok(__('integrations.mail_integration.sent', ['to' => $to, 'mailer' => $mailer]));
    }
}
