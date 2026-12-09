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
        return 'Unsplash photos';
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::ContentSources;
    }

    public function description(): string
    {
        return 'The newsroom picks a free photo for each article and credits the photographer. The test searches one photo.';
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
            $this->secret('access_key', 'Access key', $saved)
                ->helperText(new HtmlString('Create an app at <a href="https://unsplash.com/oauth/applications" target="_blank" rel="noopener" style="text-decoration:underline">unsplash.com/oauth/applications</a> and copy its Access Key (free: 50 requests an hour; 5,000 once the app is approved).')),
            TextInput::make('app_name')
                ->label('App name')
                ->required()->maxLength(60)->alphaDash()
                ->helperText('Added to the credit links, as Unsplash asks (utm_source).'),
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
            return TestResult::fail('Unsplash answered '.$response->status().': '.mb_substr((string) ($response->json('errors.0') ?? $response->body()), 0, 200));
        }

        $left = $response->header('X-Ratelimit-Remaining');

        return TestResult::ok('Found '.number_format((int) $response->json('total')).' photos for "stock market".'.($left !== '' ? " {$left} requests left this hour." : ''));
    }
}
