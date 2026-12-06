<?php

declare(strict_types=1);

namespace Modules\Articles\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Articles\Models\Category;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Category>
 */
interface CategoryRepositoryInterface extends RepositoryInterface
{
    public function slugExists(string $slug, ?int $exceptId = null): bool;

    public function findBySlug(string $slug): ?Category;

    /** Main categories with their sub-categories, ordered. @return Collection<int, Category> */
    public function tree(bool $activeOnly = false): Collection;

    /** @return Collection<int, Category> */
    public function roots(?int $exceptId = null): Collection;

    public function hasChildren(Category $category): bool;

    public function hasArticles(Category $category): bool;

    public function nextSortOrder(?int $parentId): int;

    public function isEmpty(): bool;

    /** Active category by its URL path ("crypto" or "crypto/bitcoin"), with parent and children. */
    public function findActiveByPath(string $path): ?Category;

    /** Active main categories shown in the menu, with their active children. */
    public function menu(): Collection;

    /** Active main categories for the home page sections (featured first). */
    public function homeSections(int $limit): Collection;

    /** Every active category (main ones first), with parent and SEO data, for sitemaps. */
    public function allActive(): Collection;
}
