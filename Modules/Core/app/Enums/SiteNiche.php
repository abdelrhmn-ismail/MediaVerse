<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

use Filament\Support\Contracts\HasLabel;

enum SiteNiche: string implements HasLabel
{
    case Business = 'business';
    case Gaming = 'gaming';
    case GeneralNews = 'news';

    public function getLabel(): string
    {
        return match ($this) {
            self::Business => 'Business & Finance',
            self::Gaming => 'Gaming',
            self::GeneralNews => 'General News',
        };
    }
}
