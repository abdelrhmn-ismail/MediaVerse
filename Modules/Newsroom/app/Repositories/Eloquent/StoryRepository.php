<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Models\Story;
use Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface;

/**
 * @extends BaseRepository<Story>
 */
class StoryRepository extends BaseRepository implements StoryRepositoryInterface
{
    protected string $model = Story::class;

    public function latest(int $limit): Collection
    {
        return $this->query()->with('article')->latest('id')->limit($limit)->get();
    }
}
