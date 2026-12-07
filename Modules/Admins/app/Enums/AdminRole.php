<?php

declare(strict_types=1);

namespace Modules\Admins\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AdminRole: string implements HasColor, HasLabel
{
    /** Full access: sites, admin users and all content. */
    case SuperAdmin = 'super_admin';

    /** Content only: writes, reviews and publishes. Limiting editors to specific sites is still to be decided (PLAN.md §9). */
    case Editor = 'editor';

    /** Writes articles and submits them for review; an editor or super admin publishes them. */
    case Writer = 'writer';

    /** Can publish, schedule and change live content. */
    public function canPublish(): bool
    {
        return $this !== self::Writer;
    }

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Editor => 'Editor',
            self::Writer => 'Writer',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::SuperAdmin => 'danger',
            self::Editor => 'info',
            self::Writer => 'gray',
        };
    }
}
