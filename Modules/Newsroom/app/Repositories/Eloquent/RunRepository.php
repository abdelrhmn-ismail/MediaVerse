<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Models\Run;
use Modules\Newsroom\Repositories\Contracts\RunRepositoryInterface;

/**
 * @extends BaseRepository<Run>
 */
class RunRepository extends BaseRepository implements RunRepositoryInterface
{
    protected string $model = Run::class;

    public function todayTotals(): array
    {
        $row = $this->query()
            ->where('created_at', '>=', today())
            ->selectRaw("COUNT(*) requests, COALESCE(SUM(prompt_tokens + completion_tokens), 0) tokens, SUM(status = 'failed') failed")
            ->first();

        return [
            'requests' => (int) ($row->requests ?? 0),
            'tokens' => (int) ($row->tokens ?? 0),
            'failed' => (int) ($row->failed ?? 0),
        ];
    }

    public function forStory(int $storyId): \Illuminate\Database\Eloquent\Collection
    {
        return $this->query()->where('story_id', $storyId)->orderBy('id')->get();
    }
}
