<?php

declare(strict_types=1);

namespace Modules\Markets\MarketData;

/**
 * Where prices come from. Chosen in the admin: Integrations › Market data (config/markets.php).
 */
interface MarketDataProvider
{
    /** Shown in the admin: "Demo prices", "Twelve Data". */
    public function name(): string;

    /** Made-up prices: the site labels them "Demo prices". */
    public function isDemo(): bool;

    /**
     * Latest quotes, keyed by symbol. Symbols the provider does not know are left out.
     *
     * @param  list<string>  $symbols
     * @return array<string, Quote>
     *
     * @throws MarketDataException when the provider cannot be used at all (bad key, limit reached, down)
     */
    public function quotes(array $symbols): array;
}
