<?php

declare(strict_types=1);

namespace Modules\Newsroom\Ai;

use RuntimeException;

/** Every provider and model of the chain is used up, resting or failing right now. */
class NoAiAvailableException extends RuntimeException
{
}
