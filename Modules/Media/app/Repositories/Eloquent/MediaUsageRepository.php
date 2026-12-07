<?php

declare(strict_types=1);

namespace Modules\Media\Repositories\Eloquent;

use Illuminate\Support\Collection;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Authors\Models\Author;
use Modules\Media\Repositories\Contracts\MediaUsageRepositoryInterface;
use Modules\Pages\Models\Page;
use Modules\Seo\Models\SeoMeta;

class MediaUsageRepository implements MediaUsageRepositoryInterface
{
    public function articlesUsing(string $path): Collection
    {
        return Article::query()
            ->withTrashed()
            ->where(fn ($query) => $query
                ->where('featured_image', $path)
                ->orWhere('body', 'like', '%'.$this->escapeLike($path).'%'))
            ->orderBy('title')
            ->get(['id', 'title', 'featured_image', 'deleted_at']);
    }

    public function pagesUsing(string $path): Collection
    {
        return Page::query()
            ->where('body', 'like', '%'.$this->escapeLike($path).'%')
            ->orderBy('title')
            ->get(['id', 'title']);
    }

    public function categoriesUsing(string $path): Collection
    {
        return Category::query()->where('image', $path)->orderBy('name')->get(['id', 'name']);
    }

    public function authorsUsing(string $path): Collection
    {
        return Author::query()->where('avatar', $path)->orderBy('name')->get(['id', 'name']);
    }

    public function seoUsing(string $path): Collection
    {
        return SeoMeta::query()
            ->where(fn ($query) => $query->where('og_image', $path)->orWhere('twitter_image', $path))
            ->with('seoable')
            ->get(['id', 'seoable_type', 'seoable_id', 'og_image', 'twitter_image']);
    }

    protected function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }
}
