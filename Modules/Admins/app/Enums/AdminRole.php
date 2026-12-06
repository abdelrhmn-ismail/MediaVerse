<?php

declare(strict_types=1);

namespace Modules\Admins\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AdminRole: string implements HasColor, HasLabel
{
    /** Full access: sites, admin users and all content. */
    case SuperAdmin = 'super_admin';

    /** Content only. Limiting editors to specific sites is still to be decided (PLAN.md §9). */
    case Editor = 'editor';

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Editor => 'Editor',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::SuperAdmin => 'danger',
            self::Editor => 'info',
        };
    }
}
