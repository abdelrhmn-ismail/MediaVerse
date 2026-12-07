<?php

declare(strict_types=1);

namespace Modules\Newsroom\Ai;

use RuntimeException;

/**
 * A provider call that failed. The kind tells the chain what to do:
 * rest the model for a while and move on, or just move on.
 */
class AiException extends RuntimeException
{
    public const RATE_LIMIT = 'rate_limit';     // 429: rest, try the next model

    public const AUTH = 'auth';                 // bad key or no access: rest a day

    public const UNAVAILABLE = 'unavailable';   // timeout, 5xx, unknown model: rest, move on

    public const BAD_REQUEST = 'bad_request';   // this request does not suit the model: move on, no rest

    public function __construct(
        string $message,
        public readonly string $kind,
        public readonly ?int $retryAfterSeconds = null,
    ) {
        parent::__construct($message);
    }
}
