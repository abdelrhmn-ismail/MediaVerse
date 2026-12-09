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

    /**
     * Published on its own when the article earns it (ConfidenceService: clean check, 3+ sources,
     * not a sensitive topic, a category and type editors already trust); the rest waits for review.
     */
    case Confidence = 'confidence';

    /** Scheduled within the publishing hours and goes live by itself. */
    case Auto = 'auto';

}
