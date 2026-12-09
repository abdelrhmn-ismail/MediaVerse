<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

/** What happens to an article the newsroom has written and checked. */
enum ReviewMode: string implements HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'review_mode';

    /** Saved as "Pending review": an editor publishes it. */
    case Review = 'review';

    /** Scheduled within the publishing hours and goes live by itself. */
    case Auto = 'auto';

}
