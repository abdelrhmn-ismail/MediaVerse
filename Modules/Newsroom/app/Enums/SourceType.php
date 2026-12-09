<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** Free sources of the day's stories (no keys needed). */
enum SourceType: string implements HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'newsroom_source_type';

    /** Google Trends "Trending now" RSS for a country. */
    case Trends = 'trends';

    /** An outlet's RSS or Atom feed. */
    case Rss = 'rss';

    /** GDELT DOC API search (news worldwide, updated every 15 minutes). */
    case Gdelt = 'gdelt';

}
