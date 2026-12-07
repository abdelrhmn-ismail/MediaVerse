<?php

declare(strict_types=1);

namespace Modules\Markets\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Markets\MarketData\Quote;
use Modules\Markets\Models\MarketInstrument;
use Modules\Markets\Repositories\Contracts\MarketInstrumentRepositoryInterface;

/**
 * @extends BaseRepository<MarketInstrument>
 */
class MarketInstrumentRepository extends BaseRepository implements MarketInstrumentRepositoryInterface
{
    protected string $model = MarketInstrument::class;

    public function activeInOrder(): Collection
    {
        return $this->query()->where('is_active', true)->orderBy('position')->orderBy('id')->get();
    }

    public function symbols(): array
    {
        return $this->query()->pluck('symbol')->all();
    }

    public function findBySymbol(string $symbol): ?MarketInstrument
    {
        return $this->query()->where('symbol', $symbol)->first();
    }

    public function savePositions(array $ids): void
    {
        DB::connection((new MarketInstrument)->getConnectionName())->transaction(function () use ($ids): void {
            foreach (array_values($ids) as $index => $id) {
                $this->query()->whereKey($id)->update(['position' => $index + 1]);
            }
        });
    }

    public function nextPosition(): int
    {
        return (int) $this->query()->max('position') + 1;
    }

    public function saveQuote(MarketInstrument $instrument, Quote $quote): void
    {
        $instrument->forceFill([
            'price' => $quote->price,
            'previous_close' => $quote->previousClose,
            'change' => $quote->change,
            'change_percent' => $quote->changePercent,
            'currency' => $quote->currency,
            'market_open' => $quote->marketOpen,
            'quoted_at' => $quote->quotedAt,
        ])->save();
    }
}
