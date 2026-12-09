<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Seo;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;
use Modules\Seo\Services\WebVitalsService;

/**
 * Core Web Vitals (config('seo.pagespeed.api_key')): one Google API key, free, for the Chrome UX Report
 * API (real visitors' LCP, INP, CLS) and PageSpeed Insights (lab test of a page). Shown per site in
 * SEO tools › Core Web Vitals.
 */
class PageSpeedIntegration extends Integration
{
    /** A public site CrUX always knows, used by the test. */
    protected const TEST_ORIGIN = 'https://web.dev';

    public function key(): string
    {
        return 'pagespeed';
    }

    public function label(): string
    {
        return __('integrations.pagespeed_integration.name');
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::Seo;
    }

    public function description(): string
    {
        return __('integrations.pagespeed_integration.description');
    }

    public function defaults(): array
    {
        return ['api_key' => null];
    }

    public function secrets(): array
    {
        return ['api_key'];
    }

    public function fields(array $saved): array
    {
        return [
            $this->secret('api_key', __('integrations.common.api_key'), $saved)
                ->helperText(new HtmlString(__('integrations.pagespeed_integration.key_help', ['link' => '<a href="https://console.cloud.google.com/apis/credentials" target="_blank" rel="noopener" style="text-decoration:underline">console.cloud.google.com/apis/credentials</a>']))),
        ];
    }

    public function toConfig(array $values): array
    {
        return ['seo.pagespeed.api_key' => self::filled($values['api_key'] ?? null) ? (string) $values['api_key'] : null];
    }

    public function isConfigured(array $values): bool
    {
        return self::filled($values['api_key'] ?? null);
    }

    public function test(array $values): TestResult
    {
        $response = Http::timeout(20)->post(WebVitalsService::CRUX_API.'?key='.urlencode((string) $values['api_key']), ['origin' => self::TEST_ORIGIN]);

        if (! $response->successful()) {
            return TestResult::fail(__('integrations.pagespeed_integration.answered', ['status' => $response->status()]).': '.mb_substr((string) ($response->json('error.message') ?? $response->body()), 0, 200));
        }

        return TestResult::ok(__('integrations.pagespeed_integration.works'));
    }
}
