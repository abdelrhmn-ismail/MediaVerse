<?php

declare(strict_types=1);

namespace Modules\Sites\Repositories\Contracts;

/**
 * Settings of the current site (its own database).
 */
interface SiteSettingRepositoryInterface
{
    /** @return array<string, array> group => values */
    public function all(): array;

    /** @param array<string, array|null> $groups */
    public function saveGroups(array $groups): void;
}
