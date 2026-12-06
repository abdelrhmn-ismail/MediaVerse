<?php

declare(strict_types=1);

namespace Modules\Sites\Repositories\Eloquent;

use Illuminate\Support\Collection;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Authors\Models\Author;
use Modules\Sites\Repositories\Contracts\SiteContentSearchRepositoryInterface;

class SiteContentSearchRepository implements SiteContentSearchRepositoryInterface
{
    public function articlesByTitle(string $term, int $limit): Collection
    {
        return Article::query()
            ->with('category.parent')
            ->where('title', 'like', $this->like($term))
            ->latest('updated_at')
            ->limit($limit)
            ->get();
    }

    public function categoriesByName(string $term, int $limit): Collection
    {
        return Category::query()->with('parent')->where('name', 'like', $this->like($term))->orderBy('name')->limit($limit)->get();
    }

    public function authorsByName(string $term, int $limit): Collection
    {
        return Author::query()->where('name', 'like', $this->like($term))->orderBy('name')->limit($limit)->get();
    }

    protected function like(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
    }
}
