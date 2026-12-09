<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Seo\Models\Topic;

/**
 * @extends RepositoryInterface<Topic>
 */
interface TopicRepositoryInterface extends RepositoryInterface
{
    public function findActiveBySlug(string $slug): ?Topic;

    /** @return Collection<int, Topic> */
    public function active(): Collection;

    public function slugExists(string $slug, ?int $exceptId = null): bool;
}
