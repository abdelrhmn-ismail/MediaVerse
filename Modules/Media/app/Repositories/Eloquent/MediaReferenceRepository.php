<?php

declare(strict_types=1);

namespace Modules\Media\Repositories\Eloquent;

use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Authors\Models\Author;
use Modules\Media\Repositories\Contracts\MediaReferenceRepositoryInterface;
use Modules\Pages\Models\Page;
use Modules\Seo\Models\SeoMeta;

class MediaReferenceRepository implements MediaReferenceRepositoryInterface
{
    public function articlesWithMedia(): LazyCollection
    {
        return Article::query()
            ->withTrashed()
            ->where(fn ($query) => $query->whereNotNull('featured_image')->orWhereNotNull('body'))
            ->select(['id', 'featured_image', 'body'])
            ->lazyById(200);
    }

    public function updateArticle(int $id, array $values): void
    {
        Article::query()->withTrashed()->whereKey($id)->toBase()->update($values);
    }

    public function pagesWithText(): LazyCollection
    {
        return Page::query()->whereNotNull('body')->select(['id', 'body'])->lazyById(200);
    }

    public function updatePage(int $id, array $values): void
    {
        Page::query()->whereKey($id)->toBase()->update($values);
    }

    public function categoriesWithImage(): Collection
    {
        return Category::query()->whereNotNull('image')->get(['id', 'image']);
    }

    public function updateCategory(int $id, array $values): void
    {
        Category::query()->whereKey($id)->toBase()->update($values);
    }

    public function authorsWithAvatar(): Collection
    {
        return Author::query()->whereNotNull('avatar')->get(['id', 'avatar']);
    }

    public function updateAuthor(int $id, array $values): void
    {
        Author::query()->whereKey($id)->toBase()->update($values);
    }

    public function seoWithImages(): Collection
    {
        return SeoMeta::query()
            ->where(fn ($query) => $query->whereNotNull('og_image')->orWhereNotNull('twitter_image'))
            ->get(['id', 'og_image', 'twitter_image']);
    }

    public function updateSeo(int $id, array $values): void
    {
        SeoMeta::query()->whereKey($id)->toBase()->update($values);
    }
}
