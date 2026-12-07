<?php

declare(strict_types=1);

namespace Modules\Media\Repositories\Contracts;

use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Authors\Models\Author;
use Modules\Pages\Models\Page;
use Modules\Seo\Models\SeoMeta;

/**
 * Every column of the current site that stores a media path (media:move-to-r2 rewrites them).
 * Updates are quiet: no timestamps, no model events (moving a file is not an edit).
 */
interface MediaReferenceRepositoryInterface
{
    /**
     * Articles (trashed ones too) with a featured image or a text: id, featured_image, body.
     *
     * @return LazyCollection<int, Article>
     */
    public function articlesWithMedia(): LazyCollection;

    /** @param  array<string, mixed>  $values */
    public function updateArticle(int $id, array $values): void;

    /**
     * Pages with a text: id, body.
     *
     * @return LazyCollection<int, Page>
     */
    public function pagesWithText(): LazyCollection;

    /** @param  array<string, mixed>  $values */
    public function updatePage(int $id, array $values): void;

    /** @return Collection<int, Category> categories with an image: id, image */
    public function categoriesWithImage(): Collection;

    /** @param  array<string, mixed>  $values */
    public function updateCategory(int $id, array $values): void;

    /** @return Collection<int, Author> authors with a photo: id, avatar */
    public function authorsWithAvatar(): Collection;

    /** @param  array<string, mixed>  $values */
    public function updateAuthor(int $id, array $values): void;

    /** @return Collection<int, SeoMeta> SEO rows with a share image: id, og_image, twitter_image */
    public function seoWithImages(): Collection;

    /** @param  array<string, mixed>  $values */
    public function updateSeo(int $id, array $values): void;
}
