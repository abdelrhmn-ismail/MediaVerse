<?php

declare(strict_types=1);

namespace Modules\Authors\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Authors\Models\Author;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Author>
 */
interface AuthorRepositoryInterface extends RepositoryInterface
{
    public function slugExists(string $slug, ?int $exceptId = null): bool;

    public function findBySlug(string $slug): ?Author;

    /** @return Collection<int, Author> */
    public function active(): Collection;

    /** Active authors with their SEO data, for sitemaps. */
    public function activeForSitemap(): Collection;

    public function hasArticles(Author $author): bool;

    public function findActiveBySlug(string $slug): ?Author;
}
