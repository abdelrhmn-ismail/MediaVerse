<?php

declare(strict_types=1);

namespace Modules\Integrations\Integrations\Markets;

use Carbon\CarbonImmutable;
use Illuminate\Support\HtmlString;
use Modules\Integrations\Enums\IntegrationGroup;
use Modules\Integrations\Support\Integration;
use Modules\Integrations\Support\TestResult;
use Modules\Newsroom\Services\EventFeedService;
use Throwable;

/**
 * Free calendars of scheduled events for the newsroom's previews (config('newsroom.events')):
 * FRED (US economic reports) and Finnhub (earnings dates). Each site switches them on in
 * Settings › Newsroom; both keys are free.
 */
class EventCalendarsIntegration extends Integration
{
    public function key(): string
    {
        return 'event_calendars';
    }

    public function label(): string
    {
        return __('integrations.event_calendars_integration.name');
    }

    public function group(): IntegrationGroup
    {
        return IntegrationGroup::MarketData;
    }

    public function description(): string
    {
        return __('integrations.event_calendars_integration.description');
    }

    public function defaults(): array
    {
        return ['fred_key' => null, 'finnhub_key' => null];
    }

    public function secrets(): array
    {
        return ['fred_key', 'finnhub_key'];
    }

    public function fields(array $saved): array
    {
        return [
            $this->secret('fred_key', __('integrations.event_calendars_integration.fred_key'), $saved)
                ->helperText(new HtmlString(__('integrations.event_calendars_integration.fred_help', ['link' => '<a href="https://fred.stlouisfed.org/docs/api/api_key.html" target="_blank" rel="noopener" style="text-decoration:underline">fred.stlouisfed.org</a>']))),
            $this->secret('finnhub_key', __('integrations.event_calendars_integration.finnhub_key'), $saved)
                ->helperText(new HtmlString(__('integrations.event_calendars_integration.finnhub_help', ['link' => '<a href="https://finnhub.io/register" target="_blank" rel="noopener" style="text-decoration:underline">finnhub.io</a>']))),
        ];
    }

    public function toConfig(array $values): array
    {
        return [
            'newsroom.events.fred_key' => $values['fred_key'] ?: null,
            'newsroom.events.finnhub_key' => $values['finnhub_key'] ?: null,
        ];
    }

    public function isConfigured(array $values): bool
    {
        return self::filled($values['fred_key'] ?? null) || self::filled($values['finnhub_key'] ?? null);
    }

    public function test(array $values): TestResult
    {
        $feeds = app(EventFeedService::class);
        $from = CarbonImmutable::now();
        $until = $from->addDays(30);
        $lines = [];
        $ok = true;

        if (self::filled($values['fred_key'] ?? null)) {
            try {
                $lines[] = 'FRED: '.trans_choice('integrations.event_calendars_integration.reports_found', $n = count($feeds->fred((string) $values['fred_key'], $from, $until)), ['count' => $n]);
            } catch (Throwable $e) {
                $ok = false;
                $lines[] = mb_substr($e->getMessage(), 0, 150);
            }
        }

        if (self::filled($values['finnhub_key'] ?? null)) {
            try {
                $lines[] = 'Finnhub: '.trans_choice('integrations.event_calendars_integration.earnings_found', $n = count($feeds->earnings((string) $values['finnhub_key'], ['AAPL' => 'Apple', 'MSFT' => 'Microsoft', 'NVDA' => 'Nvidia'], $from, $from->addDays(120))), ['count' => $n]);
            } catch (Throwable $e) {
                $ok = false;
                $lines[] = mb_substr($e->getMessage(), 0, 150);
            }
        }

        return new TestResult($ok, implode(' ', $lines));
    }
}
