<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Seo\Models\Topic;
use Modules\Seo\Repositories\Contracts\TopicRepositoryInterface;

/**
 * @extends BaseRepository<Topic>
 */
class TopicRepository extends BaseRepository implements TopicRepositoryInterface
{
    protected string $model = Topic::class;

    public function findActiveBySlug(string $slug): ?Topic
    {
        return $this->query()->where('slug', $slug)->where('is_active', true)->first();
    }

    public function active(): Collection
    {
        return $this->query()->where('is_active', true)->orderBy('name')->get();
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->query()->where('slug', $slug)->when($exceptId !== null, fn ($q) => $q->whereKeyNot($exceptId))->exists();
    }
}
