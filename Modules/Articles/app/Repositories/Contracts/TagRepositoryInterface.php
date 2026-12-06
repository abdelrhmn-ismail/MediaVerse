<?php

declare(strict_types=1);

namespace Modules\Articles\Repositories\Contracts;

use Modules\Articles\Models\Tag;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Tag>
 */
interface TagRepositoryInterface extends RepositoryInterface
{
    public function slugExists(string $slug, ?int $exceptId = null): bool;

    public function findBySlug(string $slug): ?Tag;
}
