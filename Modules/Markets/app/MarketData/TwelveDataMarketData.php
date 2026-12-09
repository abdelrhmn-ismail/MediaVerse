<?php

declare(strict_types=1);

namespace Modules\Markets\MarketData;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Prices from Twelve Data (https://twelvedata.com/docs, /quote endpoint, 1 credit per symbol).
 * Symbols use Twelve Data's format: AAPL, EUR/USD, BTC/USD.
 *
 * Their free plan is not licensed for showing prices to the public: a live site needs a plan
 * that allows display. The plan's per-minute limit must also cover the number of instruments.
 */
class TwelveDataMarketData implements MarketDataProvider
{
    public function __construct(
        protected ?string $key,
        protected string $url = 'https://api.twelvedata.com',
    ) {
    }

    public function name(): string
    {
        return 'Twelve Data';
    }

    public function isDemo(): bool
    {
        return false;
    }

    public function quotes(array $symbols): array
    {
        if (blank($this->key)) {
            throw new MarketDataException('Enter the Twelve Data API key in the admin (Integrations › Market data) to use Twelve Data.');
        }

        $quotes = [];

        foreach ($symbols as $symbol) {
            if ($quote = $this->quote($symbol)) {
                $quotes[$symbol] = $quote;
            }
        }

        return $quotes;
    }

    protected function quote(string $symbol): ?Quote
    {
        try {
            $data = Http::baseUrl($this->url)->timeout(10)->acceptJson()
                ->get('/quote', ['symbol' => $symbol, 'apikey' => $this->key])
                ->json();
        } catch (ConnectionException $e) {
            throw new MarketDataException('Twelve Data cannot be reached: '.$e->getMessage(), previous: $e);
        }

        if (! is_array($data) || ($data['status'] ?? null) === 'error') {
            $code = (int) ($data['code'] ?? 0);
            $message = (string) ($data['message'] ?? 'Unexpected response');

            // Bad key, plan or limit: every other symbol would fail the same way.
            if (in_array($code, [401, 403, 429], true)) {
                throw new MarketDataException("Twelve Data: {$message}");
            }

            Log::warning("Twelve Data has no quote for {$symbol}: {$message}");

            return null;
        }

        if (! is_numeric($data['close'] ?? null)) {
            return null;
        }

        $time = $data['last_quote_at'] ?? $data['timestamp'] ?? null;

        return new Quote(
            symbol: $symbol,
            price: (float) $data['close'],
            previousClose: $this->number($data['previous_close'] ?? null),
            change: $this->number($data['change'] ?? null),
            changePercent: $this->number($data['percent_change'] ?? null),
            quotedAt: is_numeric($time) ? CarbonImmutable::createFromTimestamp((int) $time) : CarbonImmutable::now(),
            currency: isset($data['currency']) ? (string) $data['currency'] : null,
            marketOpen: isset($data['is_market_open']) ? (bool) $data['is_market_open'] : null,
        );
    }

    protected function number(mixed $value): ?float
    {
        return is_numeric($value) ? (float) $value : null;
    }
}
