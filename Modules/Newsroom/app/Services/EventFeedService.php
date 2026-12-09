<?php

declare(strict_types=1);

namespace Modules\Newsroom\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Modules\Newsroom\Enums\EventKind;
use RuntimeException;

/**
 * Free calendars of scheduled events (keys in Integrations › Market data › Event calendars):
 * - FRED (St. Louis Fed): release dates of the big US reports (CPI, jobs, GDP, PCE, PPI, retail sales);
 * - Finnhub: earnings dates of the stocks a site follows (its Markets instruments).
 * Each answer becomes a list of events ready to save; nothing is saved here.
 */
class EventFeedService
{
    public const FRED = 'https://api.stlouisfed.org/fred/releases/dates';

    public const FINNHUB = 'https://finnhub.io/api/v1/calendar/earnings';

    /**
     * FRED release name => what readers call it, its keywords and its usual time (UTC, 8:30 New York).
     *
     * @var array<string, array{title: string, keywords: list<string>, details: string}>
     */
    public const RELEASES = [
        'Consumer Price Index' => ['title' => 'US CPI inflation report', 'keywords' => ['CPI', 'inflation', 'consumer prices'], 'details' => 'Monthly US consumer price inflation from the Bureau of Labor Statistics; moves rate expectations, the dollar, bonds and stocks.'],
        'Employment Situation' => ['title' => 'US jobs report (nonfarm payrolls)', 'keywords' => ['jobs report', 'nonfarm payrolls', 'unemployment rate'], 'details' => 'Monthly US jobs report: payrolls, unemployment rate and wages.'],
        'Gross Domestic Product' => ['title' => 'US GDP report', 'keywords' => ['GDP', 'economic growth', 'US economy'], 'details' => 'US economic growth estimate from the Bureau of Economic Analysis.'],
        'Personal Income and Outlays' => ['title' => 'US PCE inflation report', 'keywords' => ['PCE', 'inflation', 'consumer spending'], 'details' => 'Personal income, spending and the PCE price index, the Fed\'s preferred inflation gauge.'],
        'Producer Price Index' => ['title' => 'US PPI report', 'keywords' => ['PPI', 'producer prices', 'inflation'], 'details' => 'Monthly US producer price inflation.'],
        'Advance Monthly Sales for Retail and Food Services' => ['title' => 'US retail sales report', 'keywords' => ['retail sales', 'consumer spending'], 'details' => 'Monthly US retail sales from the Census Bureau.'],
    ];

    /** US reports come out at 8:30 New York time. */
    public const RELEASE_TIME = '08:30';

    public const NEW_YORK = 'America/New_York';

    /**
     * Big US reports between two dates.
     *
     * @return list<array{external_id: string, title: string, kind: EventKind, starts_at: CarbonImmutable, details: string, keywords: list<string>, source: string}>
     *
     * @throws RuntimeException when FRED cannot be read
     */
    public function fred(string $key, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $response = Http::timeout(20)->get(self::FRED, [
            'api_key' => $key,
            'file_type' => 'json',
            'realtime_start' => $from->toDateString(),
            'realtime_end' => $until->toDateString(),
            'include_release_dates_with_no_data' => 'true',
            'sort_order' => 'asc',
            'limit' => 1000,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('FRED: '.($response->json('error_message') ?? 'answered '.$response->status()));
        }

        $events = [];

        foreach ((array) $response->json('release_dates', []) as $row) {
            $name = trim((string) ($row['release_name'] ?? ''));
            $date = (string) ($row['date'] ?? '');

            if (! isset(self::RELEASES[$name]) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                continue;
            }

            $release = self::RELEASES[$name];
            $events[] = [
                'external_id' => 'fred:'.($row['release_id'] ?? $name).':'.$date,
                'title' => $release['title'],
                'kind' => EventKind::Economic,
                'starts_at' => CarbonImmutable::parse($date.' '.self::RELEASE_TIME, self::NEW_YORK)->utc(),
                'details' => $release['details'],
                'keywords' => $release['keywords'],
                'source' => 'fred',
            ];
        }

        return $events;
    }

    /**
     * Earnings dates of these stocks between two dates.
     *
     * @param  array<string, string>  $stocks  symbol => name (e.g. AAPL => Apple)
     * @return list<array{external_id: string, title: string, kind: EventKind, starts_at: CarbonImmutable, details: string, keywords: list<string>, source: string}>
     *
     * @throws RuntimeException when Finnhub cannot be read
     */
    public function earnings(string $key, array $stocks, CarbonImmutable $from, CarbonImmutable $until): array
    {
        $events = [];

        foreach ($stocks as $symbol => $name) {
            $response = Http::timeout(20)->get(self::FINNHUB, [
                'from' => $from->toDateString(),
                'to' => $until->toDateString(),
                'symbol' => $symbol,
                'token' => $key,
            ]);

            if (! $response->successful()) {
                throw new RuntimeException('Finnhub: '.($response->json('error') ?? 'answered '.$response->status()));
            }

            foreach ((array) $response->json('earningsCalendar', []) as $row) {
                $date = (string) ($row['date'] ?? '');

                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
                    continue;
                }

                $quarter = (int) ($row['quarter'] ?? 0);
                $year = (int) ($row['year'] ?? 0);
                $period = $quarter > 0 && $year > 0 ? " Q{$quarter} {$year}" : '';
                $estimate = isset($row['epsEstimate']) && is_numeric($row['epsEstimate']) ? ' Analysts expect earnings per share of $'.number_format((float) $row['epsEstimate'], 2).' (Finnhub consensus).' : '';

                $events[] = [
                    'external_id' => "finnhub:{$symbol}:{$date}",
                    'title' => "{$name} ({$symbol}){$period} earnings",
                    'kind' => EventKind::Earnings,
                    'starts_at' => CarbonImmutable::parse($date.' '.$this->earningsTime((string) ($row['hour'] ?? '')), self::NEW_YORK)->utc(),
                    'details' => "{$name} reports quarterly results".match ((string) ($row['hour'] ?? '')) {
                        'bmo' => ' before the US market opens.',
                        'amc' => ' after the US market closes.',
                        default => '.',
                    }.$estimate,
                    'keywords' => ["{$name} earnings", "{$symbol} stock", $name],
                    'source' => 'finnhub',
                ];
            }
        }

        return $events;
    }

    /** New York time of an earnings report: before the open, after the close, or during the day. */
    protected function earningsTime(string $hour): string
    {
        return match ($hour) {
            'bmo' => '07:00',
            'amc' => '16:15',
            default => '12:00',
        };
    }
}
