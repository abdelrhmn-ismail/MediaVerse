<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Content;

use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\Http;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;

/**
 * The free, keyless sources the newsroom reads to find the day's stories
 * (config('newsroom.discovery')). Each site's own RSS feeds are set in that site's newsroom.
 */
class TrendSourcesIntegration extends Integration
{
    public const GOOGLE_TRENDS = 'https://trends.google.com/trending/rss';

    public const GDELT = 'https://api.gdeltproject.org/api/v2/doc/doc';

    public function key(): string
    {
        return 'trends';
    }

    public function label(): string
    {
        return __('integrations.trend_sources_integration.name');
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::ContentSources;
    }

    public function description(): string
    {
        return __('integrations.trend_sources_integration.description');
    }

    public function defaults(): array
    {
        return ['google_trends' => true, 'gdelt' => true, 'wikipedia' => true];
    }

    public function fields(array $saved): array
    {
        return [
            Toggle::make('google_trends')->label(__('integrations.trend_sources_integration.google_trends'))->helperText(__('integrations.trend_sources_integration.what_people_search_today_per_country')),
            Toggle::make('gdelt')->label(__('integrations.trend_sources_integration.gdelt_news_index'))->helperText(__('integrations.trend_sources_integration.worldwide_news_articles_last_hours_searchable')),
            Toggle::make('wikipedia')->label(__('integrations.trend_sources_integration.wikipedia'))->helperText(__('integrations.trend_sources_integration.wikipedia_help')),
        ];
    }

    public function toConfig(array $values): array
    {
        return [
            'newsroom.discovery.google_trends' => (bool) ($values['google_trends'] ?? false),
            'newsroom.discovery.gdelt' => (bool) ($values['gdelt'] ?? false),
            'newsroom.discovery.wikipedia' => (bool) ($values['wikipedia'] ?? true),
        ];
    }

    public function isConfigured(array $values): bool
    {
        return true;
    }

    public function isOff(array $values): bool
    {
        return ! ($values['google_trends'] ?? false) && ! ($values['gdelt'] ?? false) && ! ($values['wikipedia'] ?? true);
    }

    public function test(array $values): TestResult
    {
        $results = [];
        $ok = true;

        if ($values['google_trends'] ?? false) {
            [$count, $error] = $this->count(fn () => Http::timeout(15)->get(self::GOOGLE_TRENDS, ['geo' => 'US']), fn ($response): int => substr_count($response->body(), '<item>'));
            $ok = $ok && $count > 0;
            $results[] = 'Google Trends: '.($count > 0 ? __('integrations.trend_sources_integration.trends_found', ['count' => $count]) : $error);
        }

        if ($values['gdelt'] ?? false) {
            // GDELT is slow to answer (often 10 to 20 seconds).
            [$count, $error] = $this->count(fn () => Http::connectTimeout(30)->timeout(45)->get(self::GDELT, ['query' => 'economy sourcelang:english', 'mode' => 'artlist', 'format' => 'json', 'maxrecords' => 5, 'timespan' => '1d']), fn ($response): int => count((array) $response->json('articles', [])));
            $ok = $ok && $count > 0;
            $results[] = 'GDELT: '.($count > 0 ? __('integrations.trend_sources_integration.articles_found', ['count' => $count]) : $error);
        }

        if ($values['wikipedia'] ?? true) {
            [$count, $error] = $this->count(
                fn () => Http::withHeaders(['User-Agent' => \Modules\Newsroom\Services\PageReader::USER_AGENT])->timeout(15)->get(\Modules\Newsroom\Services\InterestService::WIKIPEDIA.'/'.now('UTC')->subDays(2)->format('Y/m/d')),
                fn ($response): int => count((array) $response->json('items.0.articles', [])),
            );
            $ok = $ok && $count > 0;
            $results[] = 'Wikipedia: '.($count > 0 ? __('integrations.trend_sources_integration.pages_found', ['count' => $count]) : $error);
        }

        return new TestResult($ok, $results === [] ? __('integrations.trend_sources_integration.both_off') : implode(' ', $results));
    }

    /**
     * Calls one source and counts what came back; a failure becomes a short message.
     *
     * @param  \Closure(): \Illuminate\Http\Client\Response  $request
     * @param  \Closure(\Illuminate\Http\Client\Response): int  $count
     * @return array{0: int, 1: string}
     */
    protected function count(\Closure $request, \Closure $count): array
    {
        try {
            $response = $request();
        } catch (\Throwable $e) {
            return [0, __('integrations.trend_sources_integration.no_answer', ['error' => mb_substr($e->getMessage(), 0, 80)])];
        }

        if (! $response->successful()) {
            return [0, $response->status() === 429 ? __('integrations.trend_sources_integration.busy') : __('integrations.trend_sources_integration.answered_status', ['status' => $response->status()])];
        }

        $found = $count($response);

        return [$found, $found > 0 ? '' : __('integrations.trend_sources_integration.empty')];
    }
}
