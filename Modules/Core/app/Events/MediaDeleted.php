<?php

declare(strict_types=1);

namespace Modules\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** A file was deleted by SiteMedia (the Media module removes it from the library). */
final class MediaDeleted
{
    use Dispatchable;

    public function __construct(
        public readonly string $path,
    ) {
    }
}
