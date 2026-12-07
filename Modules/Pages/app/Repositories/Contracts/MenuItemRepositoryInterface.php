<?php

declare(strict_types=1);

namespace Modules\Pages\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Pages\Enums\MenuItemType;
use Modules\Pages\Enums\MenuLocation;
use Modules\Pages\Models\MenuItem;

/**
 * @extends RepositoryInterface<MenuItem>
 */
interface MenuItemRepositoryInterface extends RepositoryInterface
{
    /**
     * Top-level links of a menu with their children, in order. Inactive ones included unless $activeOnly.
     *
     * @return Collection<int, MenuItem>
     */
    public function tree(MenuLocation $location, bool $activeOnly = false): Collection;

    /**
     * Replace every link of a menu. Each item: attributes plus "children" (list of attributes).
     *
     * @param  list<array<string, mixed>>  $items
     */
    public function replace(MenuLocation $location, array $items): void;

    /** Whether the menu has any link, active or not. */
    public function hasAny(MenuLocation $location): bool;

    /** Remove every link (and its children) that points to this category or page. */
    public function deleteLinksTo(MenuItemType $type, int $targetId): void;
}
