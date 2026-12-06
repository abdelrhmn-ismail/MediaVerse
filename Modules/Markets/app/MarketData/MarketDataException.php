<?php

declare(strict_types=1);

namespace Modules\Markets\MarketData;

use RuntimeException;

/** The provider cannot be used right now (bad key, limit reached, down). Old prices stay. */
class MarketDataException extends RuntimeException
{
}
