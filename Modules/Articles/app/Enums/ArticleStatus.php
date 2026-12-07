<?php

declare(strict_types=1);

namespace Modules\Articles\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum ArticleStatus: string implements HasColor, HasIcon, HasLabel
{
    case Draft = 'draft';

    /** Written by a writer and waiting for an editor to publish it. */
    case Pending = 'pending';

    /** Goes live automatically at published_at (articles:publish-scheduled). */
    case Scheduled = 'scheduled';

    case Published = 'published';

    /** Removed from the site but kept. */
    case Archived = 'archived';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending review',
            default => ucfirst($this->value),
        };
    }

    /** Statuses a writer may give an article: nothing goes live without an editor. */
    public static function forWriters(): array
    {
        return [self::Draft, self::Pending];
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Pending => 'primary',
            self::Scheduled => 'info',
            self::Published => 'success',
            self::Archived => 'warning',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Draft => Heroicon::OutlinedPencilSquare,
            self::Pending => Heroicon::OutlinedEye,
            self::Scheduled => Heroicon::OutlinedClock,
            self::Published => Heroicon::OutlinedCheckCircle,
            self::Archived => Heroicon::OutlinedArchiveBox,
        };
    }
}
