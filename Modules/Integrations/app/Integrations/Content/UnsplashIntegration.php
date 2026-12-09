<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Content;

use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;

/**
 * Free photos for AI articles (config('newsroom.unsplash')). Images are shown straight from
 * Unsplash with the photographer's credit, as Unsplash's API terms ask.
 */
class UnsplashIntegration extends Integration
{
    public const API = 'https://api.unsplash.com';

    public function key(): string
    {
        return 'unsplash';
    }

    public function label(): string
    {
        return __('integrations.unsplash_integration.name');
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::ContentSources;
    }

    public function description(): string
    {
        return __('integrations.unsplash_integration.description');
    }

    public function defaults(): array
    {
        return ['access_key' => null, 'app_name' => 'mediaverse'];
    }

    public function secrets(): array
    {
        return ['access_key'];
    }

    public function fields(array $saved): array
    {
        return [
            $this->secret('access_key', __('integrations.common.access_key'), $saved)
                ->helperText(new HtmlString(__('integrations.unsplash_integration.key_help', ['link' => '<a href="https://unsplash.com/oauth/applications" target="_blank" rel="noopener" style="text-decoration:underline">unsplash.com/oauth/applications</a>']))),
            TextInput::make('app_name')
                ->label(__('integrations.unsplash_integration.app_name'))
                ->required()->maxLength(60)->alphaDash()
                ->helperText(__('integrations.unsplash_integration.added_credit_links_unsplash_asks_utm')),
        ];
    }

    public function toConfig(array $values): array
    {
        return [
            'newsroom.unsplash.access_key' => $values['access_key'] ?: null,
            'newsroom.unsplash.app_name' => (string) ($values['app_name'] ?: 'mediaverse'),
        ];
    }

    public function isConfigured(array $values): bool
    {
        return self::filled($values['access_key'] ?? null);
    }

    public function test(array $values): TestResult
    {
        $response = Http::timeout(15)
            ->withHeaders(['Authorization' => 'Client-ID '.$values['access_key'], 'Accept-Version' => 'v1'])
            ->get(self::API.'/search/photos', ['query' => 'stock market', 'per_page' => 1]);

        if (! $response->successful()) {
            return TestResult::fail(__('integrations.unsplash_integration.answered', ['status' => $response->status()]).': '.mb_substr((string) ($response->json('errors.0') ?? $response->body()), 0, 200));
        }

        $left = $response->header('X-Ratelimit-Remaining');

        return TestResult::ok(__('integrations.unsplash_integration.found', ['count' => number_format((int) $response->json('total'))]).($left !== '' ? ' '.__('integrations.unsplash_integration.left', ['left' => $left]) : ''));
    }
}
