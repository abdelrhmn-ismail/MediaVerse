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
        return 'Trend sources';
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::ContentSources;
    }

    public function description(): string
    {
        return 'Free sources with no key. Each site\'s own news feeds (RSS) and region are set in that site\'s Newsroom settings. The test reads each source once.';
    }

    public function defaults(): array
    {
        return ['google_trends' => true, 'gdelt' => true];
    }

    public function fields(array $saved): array
    {
        return [
            Toggle::make('google_trends')->label('Google Trends')->helperText('What people search for today, per country.'),
            Toggle::make('gdelt')->label('GDELT news index')->helperText('Worldwide news articles of the last hours, searchable by topic.'),
        ];
    }

    public function toConfig(array $values): array
    {
        return [
            'newsroom.discovery.google_trends' => (bool) ($values['google_trends'] ?? false),
            'newsroom.discovery.gdelt' => (bool) ($values['gdelt'] ?? false),
        ];
    }

    public function isConfigured(array $values): bool
    {
        return true;
    }

    public function isOff(array $values): bool
    {
        return ! ($values['google_trends'] ?? false) && ! ($values['gdelt'] ?? false);
    }

    public function test(array $values): TestResult
    {
        $results = [];
        $ok = true;

        if ($values['google_trends'] ?? false) {
            [$count, $error] = $this->count(fn () => Http::timeout(15)->get(self::GOOGLE_TRENDS, ['geo' => 'US']), fn ($response): int => substr_count($response->body(), '<item>'));
            $ok = $ok && $count > 0;
            $results[] = $count > 0 ? "Google Trends: {$count} trends." : "Google Trends: {$error}";
        }

        if ($values['gdelt'] ?? false) {
            // GDELT is slow to answer (often 10 to 20 seconds).
            [$count, $error] = $this->count(fn () => Http::connectTimeout(30)->timeout(45)->get(self::GDELT, ['query' => 'economy sourcelang:english', 'mode' => 'artlist', 'format' => 'json', 'maxrecords' => 5, 'timespan' => '1d']), fn ($response): int => count((array) $response->json('articles', [])));
            $ok = $ok && $count > 0;
            $results[] = $count > 0 ? "GDELT: {$count} articles." : "GDELT: {$error}";
        }

        return new TestResult($ok, $results === [] ? 'Both sources are off.' : implode(' ', $results));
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
            return [0, 'no answer ('.mb_substr($e->getMessage(), 0, 80).').'];
        }

        if (! $response->successful()) {
            return [0, $response->status() === 429 ? 'busy (it allows one request every few seconds): test again in a moment.' : 'answered '.$response->status().'.'];
        }

        $found = $count($response);

        return [$found, $found > 0 ? '' : 'answered, but with nothing in it.'];
    }
}
