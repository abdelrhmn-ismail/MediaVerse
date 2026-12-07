<?php

declare(strict_types=1);

namespace Modules\Pages\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Pages\Enums\MenuItemType;
use Modules\Pages\Enums\MenuLocation;
use Modules\Pages\Models\MenuItem;
use Modules\Pages\Repositories\Contracts\MenuItemRepositoryInterface;

/**
 * @extends BaseRepository<MenuItem>
 */
class MenuItemRepository extends BaseRepository implements MenuItemRepositoryInterface
{
    protected string $model = MenuItem::class;

    public function tree(MenuLocation $location, bool $activeOnly = false): Collection
    {
        return $this->query()
            ->where('location', $location)
            ->whereNull('parent_id')
            ->when($activeOnly, fn ($query) => $query->where('is_active', true))
            ->with(['children' => fn ($query) => $query->when($activeOnly, fn ($q) => $q->where('is_active', true))])
            ->orderBy('position')
            ->get();
    }

    public function replace(MenuLocation $location, array $items): void
    {
        DB::connection((new MenuItem)->getConnectionName())->transaction(function () use ($location, $items): void {
            // Children go with their parents (cascade on parent_id).
            $this->query()->where('location', $location)->whereNull('parent_id')->delete();

            foreach (array_values($items) as $position => $item) {
                $parent = $this->query()->create([...Arr::except($item, ['children']), 'location' => $location, 'position' => $position]);

                foreach (array_values($item['children'] ?? []) as $childPosition => $child) {
                    $this->query()->create([...$child, 'location' => $location, 'parent_id' => $parent->id, 'position' => $childPosition]);
                }
            }
        });
    }

    public function hasAny(MenuLocation $location): bool
    {
        return $this->query()->where('location', $location)->exists();
    }

    public function deleteLinksTo(MenuItemType $type, int $targetId): void
    {
        $this->query()->where('type', $type)->where('target_id', $targetId)->delete();
    }
}
