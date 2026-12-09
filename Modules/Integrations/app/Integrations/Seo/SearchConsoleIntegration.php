<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Seo;

use Filament\Forms\Components\Textarea;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;
use Modules\Seo\Services\SearchConsoleService;
use Modules\Seo\Support\GoogleServiceAccount;
use Throwable;

/**
 * Google Search Console (config('seo.search_console')): a service account's JSON key. The account
 * reads every site's property it was added to; each site's property is set in SEO › Indexing.
 */
class SearchConsoleIntegration extends Integration
{
    public function key(): string
    {
        return 'search_console';
    }

    public function label(): string
    {
        return __('integrations.search_console_integration.name');
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::Seo;
    }

    public function description(): string
    {
        return __('integrations.search_console_integration.description');
    }

    public function defaults(): array
    {
        return ['credentials' => null];
    }

    public function secrets(): array
    {
        return ['credentials'];
    }

    public function fields(array $saved): array
    {
        try {
            $email = filled($saved['credentials'] ?? null) ? GoogleServiceAccount::parse((string) $saved['credentials'])['client_email'] : null;
        } catch (Throwable) {
            $email = null;
        }

        return [
            Textarea::make('credentials')
                ->label(__('integrations.search_console_integration.key'))
                ->rows(4)
                ->placeholder($email !== null ? __('integrations.search_console_integration.saved_for', ['email' => $email]) : __('integrations.common.not_set'))
                ->helperText(new HtmlString(__('integrations.search_console_integration.key_help'))),
        ];
    }

    public function toConfig(array $values): array
    {
        return ['seo.search_console.credentials' => self::filled($values['credentials'] ?? null) ? (string) $values['credentials'] : null];
    }

    public function isConfigured(array $values): bool
    {
        return self::filled($values['credentials'] ?? null);
    }

    public function test(array $values): TestResult
    {
        config()->set('seo.search_console.credentials', (string) ($values['credentials'] ?? ''));

        try {
            $properties = app(SearchConsoleService::class)->properties();
        } catch (Throwable $e) {
            return TestResult::fail($e->getMessage());
        }

        return $properties === []
            ? TestResult::fail(__('integrations.search_console_integration.no_properties'))
            : TestResult::ok(trans_choice('integrations.search_console_integration.properties', count($properties), ['count' => count($properties), 'list' => implode(', ', array_slice($properties, 0, 5))]));
    }
}
