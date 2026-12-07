<?php

declare(strict_types=1);

namespace Modules\Pages\Enums;

use Filament\Support\Contracts\HasLabel;

/** What a menu link points to. */
enum MenuItemType: string implements HasLabel
{
    case Category = 'category';
    case Page = 'page';
    case Url = 'url';

    public function getLabel(): string
    {
        return match ($this) {
            self::Category => 'Category',
            self::Page => 'Page',
            self::Url => 'Custom link',
        };
    }
}
