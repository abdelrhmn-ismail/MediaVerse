<?php

declare(strict_types=1);

namespace Modules\Markets\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** How instruments are grouped on the markets page and the home overview (in this order). */
enum MarketGroup: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'market_group';

    case Indices = 'indices';
    case Stocks = 'stocks';
    case Currencies = 'currencies';
    case Commodities = 'commodities';
    case Crypto = 'crypto';

    public function getColor(): string
    {
        return match ($this) {
            self::Indices => 'primary',
            self::Stocks => 'info',
            self::Currencies => 'success',
            self::Commodities => 'warning',
            self::Crypto => 'gray',
        };
    }
}
