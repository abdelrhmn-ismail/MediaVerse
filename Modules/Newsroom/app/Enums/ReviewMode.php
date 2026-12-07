<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasLabel;

/** What happens to an article the newsroom has written and checked. */
enum ReviewMode: string implements HasLabel
{
    /** Saved as "Pending review": an editor publishes it. */
    case Review = 'review';

    /** Scheduled within the publishing hours and goes live by itself. */
    case Auto = 'auto';

    public function getLabel(): string
    {
        return match ($this) {
            self::Review => 'Review first (an editor publishes)',
            self::Auto => 'Publish automatically',
        };
    }
}
