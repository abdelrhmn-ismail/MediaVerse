<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Enums\StoryStatus;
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

    public function seenSince(\Carbon\CarbonInterface $since): Collection
    {
        return $this->query()
            ->where(fn ($q) => $q->where('last_seen_at', '>=', $since)->orWhere('created_at', '>=', $since))
            ->get();
    }

    public function skipUnseenSince(\Carbon\CarbonInterface $since, string $reason): int
    {
        return $this->query()
            ->where('status', StoryStatus::New)
            ->where('last_seen_at', '<', $since)
            ->update(['status' => StoryStatus::Skipped, 'error' => $reason, 'updated_at' => now()]);
    }

    public function findByFingerprint(string $fingerprint): ?Story
    {
        return $this->query()->where('fingerprint', $fingerprint)->first();
    }

    public function plannedOn(\Carbon\CarbonInterface $date): Collection
    {
        return $this->query()
            ->with(['category.parent', 'article'])
            ->whereDate('plan_date', $date->toDateString())
            ->where('status', '!=', StoryStatus::Skipped)
            ->orderByRaw('publish_at is null')
            ->orderBy('publish_at')
            ->orderByDesc('score')
            ->get();
    }

    public function candidates(\Carbon\CarbonInterface $seenSince, int $minFit, int $limit): Collection
    {
        return $this->query()
            ->where('status', StoryStatus::New)
            ->where('last_seen_at', '>=', $seenSince)
            ->where(fn ($q) => $q->whereNull('niche_fit')->orWhere('niche_fit', '>=', $minFit))
            ->orderByDesc('score')
            ->orderByDesc('last_seen_at')
            ->limit($limit)
            ->get();
    }
}
