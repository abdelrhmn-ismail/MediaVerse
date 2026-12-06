<?php

declare(strict_types=1);

namespace Modules\Authors\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Modules\Authors\Models\Author;
use Modules\Authors\Repositories\Contracts\AuthorRepositoryInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Author>
 */
class AuthorRepository extends BaseRepository implements AuthorRepositoryInterface
{
    protected string $model = Author::class;

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->query()
            ->where('slug', $slug)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    public function findBySlug(string $slug): ?Author
    {
        return $this->query()->where('slug', $slug)->first();
    }

    public function active(): Collection
    {
        return $this->query()->where('is_active', true)->orderBy('name')->get();
    }

    public function activeForSitemap(): Collection
    {
        return $this->query()->where('is_active', true)->with('seo')->orderBy('name')->get();
    }

    public function hasArticles(Author $author): bool
    {
        return $author->articles()->withTrashed()->exists();
    }

    public function findActiveBySlug(string $slug): ?Author
    {
        return $this->query()->where('slug', $slug)->where('is_active', true)->with('seo')->first();
    }
}
