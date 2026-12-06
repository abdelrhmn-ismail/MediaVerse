<?php

declare(strict_types=1);

namespace Modules\Sites\Repositories\Eloquent;

use Modules\Sites\Models\SiteSetting;
use Modules\Sites\Repositories\Contracts\SiteSettingRepositoryInterface;

class SiteSettingRepository implements SiteSettingRepositoryInterface
{
    public function all(): array
    {
        return SiteSetting::query()->pluck('value', 'group')->map(fn ($value) => $value ?? [])->all();
    }

    public function saveGroups(array $groups): void
    {
        foreach ($groups as $group => $value) {
            SiteSetting::query()->updateOrCreate(['group' => $group], ['value' => $value]);
        }
    }
}
