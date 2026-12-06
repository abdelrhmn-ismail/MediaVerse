<?php

declare(strict_types=1);

namespace Modules\Markets\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Markets\Enums\MarketGroup;

/**
 * One instrument a site shows (an index, a currency pair, a coin, ...) and its latest quote.
 *
 * @property int $id
 * @property string $symbol
 * @property string $name
 * @property MarketGroup $group
 * @property int $decimals
 * @property int $position
 * @property bool $show_in_ticker
 * @property bool $is_active
 * @property float|null $price
 * @property float|null $previous_close
 * @property float|null $change
 * @property float|null $change_percent
 * @property string|null $currency
 * @property bool|null $market_open
 * @property \Illuminate\Support\Carbon|null $quoted_at
 */
class MarketInstrument extends Model
{
    protected $table = 'market_instruments';

    protected $fillable = [
        'symbol', 'name', 'group', 'decimals', 'position', 'show_in_ticker', 'is_active',
        'price', 'previous_close', 'change', 'change_percent', 'currency', 'market_open', 'quoted_at',
    ];

    protected function casts(): array
    {
        return [
            'group' => MarketGroup::class,
            'decimals' => 'integer',
            'position' => 'integer',
            'show_in_ticker' => 'boolean',
            'is_active' => 'boolean',
            'price' => 'float',
            'previous_close' => 'float',
            'change' => 'float',
            'change_percent' => 'float',
            'market_open' => 'boolean',
            'quoted_at' => 'datetime',
        ];
    }

    public function hasQuote(): bool
    {
        return $this->price !== null;
    }
}
