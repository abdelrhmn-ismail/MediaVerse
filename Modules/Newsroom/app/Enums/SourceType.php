<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasLabel;

/** Free sources of the day's stories (no keys needed). */
enum SourceType: string implements HasLabel
{
    /** Google Trends "Trending now" RSS for a country. */
    case Trends = 'trends';

    /** An outlet's RSS or Atom feed. */
    case Rss = 'rss';

    /** GDELT DOC API search (news worldwide, updated every 15 minutes). */
    case Gdelt = 'gdelt';

    public function getLabel(): string
    {
        return match ($this) {
            self::Trends => 'Google Trends',
            self::Rss => 'RSS feed',
            self::Gdelt => 'GDELT',
        };
    }
}
