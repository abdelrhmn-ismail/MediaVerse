<?php

declare(strict_types=1);

namespace Modules\Articles\Repositories\Eloquent;

use Modules\Articles\Models\Tag;
use Modules\Articles\Repositories\Contracts\TagRepositoryInterface;
use Modules\Core\Repositories\Eloquent\BaseRepository;

/**
 * @extends BaseRepository<Tag>
 */
class TagRepository extends BaseRepository implements TagRepositoryInterface
{
    protected string $model = Tag::class;

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->query()->where('slug', $slug)->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))->exists();
    }

    public function findBySlug(string $slug): ?Tag
    {
        return $this->query()->where('slug', $slug)->first();
    }
}
