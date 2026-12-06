<?php

declare(strict_types=1);

namespace Modules\Articles\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Category>
 */
class CategoryRepository extends BaseRepository implements CategoryRepositoryInterface
{
    protected string $model = Category::class;

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->query()->where('slug', $slug)->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->exists();
    }

    public function findBySlug(string $slug): ?Category
    {
        return $this->query()->where('slug', $slug)->first();
    }

    public function tree(bool $activeOnly = false): Collection
    {
        return $this->query()
            ->whereNull('parent_id')
            ->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->with(['children' => fn ($q) => $q->when($activeOnly, fn ($q) => $q->where('is_active', true))])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function roots(?int $exceptId = null): Collection
    {
        return $this->query()
            ->whereNull('parent_id')
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function hasChildren(Category $category): bool
    {
        return $category->children()->exists();
    }

    public function hasArticles(Category $category): bool
    {
        return $category->articles()->withTrashed()->exists();
    }

    public function nextSortOrder(?int $parentId): int
    {
        return (int) $this->query()->where('parent_id', $parentId)->max('sort_order') + 1;
    }

    public function isEmpty(): bool
    {
        return ! $this->query()->exists();
    }

    public function findActiveByPath(string $path): ?Category
    {
        $slugs = explode('/', trim($path, '/'));

        if (count($slugs) > 2) {
            return null;
        }

        $query = $this->query()->where('is_active', true)->where('slug', end($slugs));

        $query = count($slugs) === 2
            ? $query->whereHas('parent', fn ($q) => $q->where('slug', $slugs[0])->where('is_active', true))
            : $query->whereNull('parent_id');

        return $query->with(['parent', 'children' => fn ($q) => $q->where('is_active', true)])->first();
    }

    public function menu(): Collection
    {
        return $this->query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->where('show_in_menu', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)->where('show_in_menu', true)])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    public function homeSections(int $limit): Collection
    {
        return $this->query()
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->with(['children' => fn ($q) => $q->where('is_active', true)])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit($limit)
            ->get();
    }

    public function allActive(): Collection
    {
        return $this->query()
            ->where('is_active', true)
            ->with(['parent', 'seo'])
            ->orderByRaw('parent_id is not null')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }
}
