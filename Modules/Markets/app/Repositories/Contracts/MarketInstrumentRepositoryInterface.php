<?php

declare(strict_types=1);

namespace Modules\Markets\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Markets\MarketData\Quote;
use Modules\Markets\Models\MarketInstrument;

/**
 * @extends RepositoryInterface<MarketInstrument>
 */
interface MarketInstrumentRepositoryInterface extends RepositoryInterface
{
    /** Active instruments in display order. @return Collection<int, MarketInstrument> */
    public function activeInOrder(): Collection;

    /** @return list<string> */
    public function symbols(): array;

    public function findBySymbol(string $symbol): ?MarketInstrument;

    /**
     * Saves the display order: the first id gets position 1, the next 2, ...
     *
     * @param  list<int>  $ids
     */
    public function savePositions(array $ids): void;

    public function nextPosition(): int;

    public function saveQuote(MarketInstrument $instrument, Quote $quote): void;
}
