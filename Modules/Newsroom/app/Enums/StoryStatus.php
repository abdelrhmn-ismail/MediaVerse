<?php

declare(strict_types=1);

namespace Modules\Newsroom\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StoryStatus: string implements HasColor, HasLabel
{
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

    public function getLabel(): string
    {
        return ucfirst($this->value);
    }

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
