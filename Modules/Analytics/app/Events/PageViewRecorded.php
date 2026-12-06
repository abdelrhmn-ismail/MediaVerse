<?php

declare(strict_types=1);

namespace Modules\Analytics\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * A (non-bot) page view was recorded. Other modules listen to it,
 * e.g. Articles increments the article's view counter.
 */
final class PageViewRecorded
{
    use Dispatchable;

    public function __construct(
        public readonly ?string $pageType,
        public readonly ?string $viewableType,
        public readonly int|string|null $viewableId,
    ) {
    }
}
