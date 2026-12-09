<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\Story;

/**
 * @extends RepositoryInterface<Story>
 */
interface StoryRepositoryInterface extends RepositoryInterface
{
    /** @return Collection<int, Story> the latest stories, newest first, with their article */
    public function latest(int $limit): Collection;
}
