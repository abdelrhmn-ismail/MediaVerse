<?php

declare(strict_types=1);

namespace Modules\Core\Filament;

use Filament\Navigation\NavigationGroup;
use Illuminate\Support\Str;

/**
 * Sidebar groups of the admin panels, in order. Pages name their group in English
 * ($navigationGroup = 'SEO tools'); the label shown comes from nav.groups.{snake name}.
 */
final class NavGroups
{
    /** @return array<string, NavigationGroup> */
    public static function make(string ...$names): array
    {
        $groups = [];

        foreach ($names as $name) {
            $groups[$name] = NavigationGroup::make()->label(fn (): string => (string) __('nav.groups.'.Str::slug($name, '_')));
        }

        return $groups;
    }
}
