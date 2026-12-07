<?php

declare(strict_types=1);

namespace Modules\Markets\MarketData;

use Carbon\CarbonImmutable;

/**
 * Made-up prices for local work, demos and tests: no network, no key.
 * Each symbol moves a little every 15 minutes around a realistic level, the same
 * on every call within that slot. The site marks them "Demo prices".
 */
class DemoMarketData implements MarketDataProvider
{
    /** Rough levels for the default instruments; other symbols get a level from their name. */
    protected const LEVELS = [
        'SPX' => 6050, 'IXIC' => 19700, 'DJI' => 44600,
        'AAPL' => 240, 'MSFT' => 440, 'NVDA' => 140,
        'EUR/USD' => 1.056, 'GBP/USD' => 1.27, 'USD/JPY' => 151.5,
        'XAU/USD' => 2680, 'WTI/USD' => 68, 'XAG/USD' => 31,
        'BTC/USD' => 99800, 'ETH/USD' => 3900,
    ];

    public function name(): string
    {
        return 'Demo prices';
    }

    public function isDemo(): bool
    {
        return true;
    }

    public function quotes(array $symbols): array
    {
        $now = CarbonImmutable::now();
        $day = $now->format('Y-m-d');
        $slot = intdiv($now->getTimestamp(), 900);
        $quotes = [];

        foreach ($symbols as $symbol) {
            $level = self::LEVELS[$symbol] ?? (50 + crc32($symbol) % 450);
            $previousClose = $level * (1 + $this->wave($symbol.'|'.$day) * 0.02);
            $price = $previousClose * (1 + $this->wave($symbol.'|'.$slot) * 0.015);
            $change = $price - $previousClose;

            $quotes[$symbol] = new Quote(
                symbol: $symbol,
                price: round($price, 6),
                previousClose: round($previousClose, 6),
                change: round($change, 6),
                changePercent: round($change / $previousClose * 100, 4),
                quotedAt: $now->setTimestamp($slot * 900),
            );
        }

        return $quotes;
    }

    /** A steady number between -1 and 1 for a given text. */
    protected function wave(string $seed): float
    {
        return (crc32($seed) % 20001) / 10000 - 1;
    }
}
