<?php

declare(strict_types=1);

namespace Modules\Media\Repositories\Contracts;

use Illuminate\Support\Collection;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Authors\Models\Author;
use Modules\Pages\Models\Page;
use Modules\Seo\Models\SeoMeta;

/**
 * Finds the site content that references a media path (for "where used").
 */
interface MediaUsageRepositoryInterface
{
    /**
     * Articles (trashed ones too: they can be restored) whose featured image is the path or
     * whose text contains it.
     *
     * @return Collection<int, Article>
     */
    public function articlesUsing(string $path): Collection;

    /** Pages whose text contains the path. @return Collection<int, Page> */
    public function pagesUsing(string $path): Collection;

    /** @return Collection<int, Category> */
    public function categoriesUsing(string $path): Collection;

    /** @return Collection<int, Author> */
    public function authorsUsing(string $path): Collection;

    /**
     * SEO data whose share images use the path, with the item they belong to.
     *
     * @return Collection<int, SeoMeta>
     */
    public function seoUsing(string $path): Collection;
}
