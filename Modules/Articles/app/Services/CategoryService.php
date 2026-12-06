<?php

declare(strict_types=1);

namespace Modules\Articles\Services;

use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Models\Category;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Core\Support\Slugger;
use Modules\Seo\Services\SeoService;

/**
 * Categories and sub-categories (max 2 levels).
 */
class CategoryService
{
    public function __construct(
        protected CategoryRepositoryInterface $categories,
        protected SeoService $seo,
    ) {
    }

    public function create(array $data): Category
    {
        $this->assertValidParent($data['parent_id'] ?? null);

        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['name']);
        $data['sort_order'] ??= $this->categories->nextSortOrder($data['parent_id'] ?? null);

        /** @var Category $category */
        $category = $this->categories->create(Arr::except($data, ['seo']));
        $this->seo->saveFor($category, $data['seo'] ?? null);

        return $category;
    }

    public function update(Category $category, array $data): Category
    {
        if (array_key_exists('parent_id', $data)) {
            $this->assertValidParent($data['parent_id'], $category);
        }

        if (array_key_exists('slug', $data) || array_key_exists('name', $data)) {
            $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: ($data['name'] ?? $category->name), $category->id);
        }

        /** @var Category $category */
        $category = $this->categories->update($category, Arr::except($data, ['seo']));
        $this->seo->saveFor($category, $data['seo'] ?? null);

        return $category;
    }

    public function canDelete(Category $category): bool
    {
        return ! $this->categories->hasChildren($category) && ! $this->categories->hasArticles($category);
    }

    public function delete(Category $category): void
    {
        if (! $this->canDelete($category)) {
            throw ValidationException::withMessages(['category' => 'Move or delete its sub-categories and articles first.']);
        }

        $this->categories->delete($category);
    }

    /**
     * Create a niche's default categories on an empty site. Returns how many were created.
     *
     * @param  array<string, list<string>>  $tree  main category => sub-category names
     */
    public function seedDefaults(array $tree): int
    {
        if (! $this->categories->isEmpty()) {
            return 0;
        }

        $count = 0;

        foreach ($tree as $main => $subs) {
            $parent = $this->create(['name' => $main]);
            $count++;

            foreach ($subs as $sub) {
                $this->create(['name' => $sub, 'parent_id' => $parent->id]);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Default categories of a niche (config articles.default_categories), on an empty site.
     */
    public function seedDefaultsForNiche(?\Modules\Core\Enums\SiteNiche $niche): int
    {
        $tree = $niche ? config('articles.default_categories.'.$niche->value, []) : [];

        return $tree === [] ? 0 : $this->seedDefaults($tree);
    }

    public function uniqueSlug(string $text, ?int $exceptId = null): string
    {
        return Slugger::unique($text, fn (string $slug) => $this->categories->slugExists($slug, $exceptId));
    }

    /**
     * A parent must be a main category, and a category that has sub-categories cannot become one.
     */
    protected function assertValidParent(mixed $parentId, ?Category $category = null): void
    {
        if (blank($parentId)) {
            return;
        }

        $parent = $this->categories->find((int) $parentId);

        if ($parent === null || ! $parent->isRoot()) {
            throw ValidationException::withMessages(['parent_id' => 'Pick a main category as the parent (only two levels are allowed).']);
        }

        if ($category !== null && ($parent->id === $category->id || $this->categories->hasChildren($category))) {
            throw ValidationException::withMessages(['parent_id' => 'A category that has sub-categories cannot become a sub-category.']);
        }
    }
}
