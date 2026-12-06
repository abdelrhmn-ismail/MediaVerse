<?php

declare(strict_types=1);

namespace Modules\Markets\MarketData;

use Carbon\CarbonImmutable;

/** One price from a market data provider. */
final readonly class Quote
{
    public function __construct(
        public string $symbol,
        public float $price,
        public ?float $previousClose,
        public ?float $change,
        public ?float $changePercent,
        public CarbonImmutable $quotedAt,
        public ?string $currency = null,
        public ?bool $marketOpen = null,
    ) {
    }
}
