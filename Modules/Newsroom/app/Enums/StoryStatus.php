<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;
use Modules\Core\Enums\Concerns\TranslatedEnum;

enum StoryStatus: string implements HasColor, HasLabel
{
    use TranslatedEnum;

    /** Key in resources/lang/{locale}/enums.php */
    public const LANG = 'story_status';

    /** Found by discovery, not planned yet. */
    case New = 'new';

    /** In a day's plan, waiting to be written. */
    case Planned = 'planned';

    /** Being researched / written / checked. */
    case Writing = 'writing';

    /** Written but stopped by the quality check: needs a person. */
    case Held = 'held';

    /** Article saved (draft, pending review, scheduled or published). */
    case Done = 'done';

    /** Not worth covering (off-topic, already covered, too old). */
    case Skipped = 'skipped';

    case Failed = 'failed';

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'gray',
            self::Planned => 'info',
            self::Writing => 'warning',
            self::Held => 'danger',
            self::Done => 'success',
            self::Skipped => 'gray',
            self::Failed => 'danger',
        };
    }
}
