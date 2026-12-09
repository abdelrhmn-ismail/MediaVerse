<?php

declare(strict_types=1);

namespace Modules\Distribution\Channels;

/** Where a post ended up: the channel's id for it and a link to it (when the channel has one). */
final readonly class PostResult
{
    public function __construct(
        public ?string $externalId = null,
        public ?string $externalUrl = null,
        public ?int $recipients = null,
    ) {
    }
}
