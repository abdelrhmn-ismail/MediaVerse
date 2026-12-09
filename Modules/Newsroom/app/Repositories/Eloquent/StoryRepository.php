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

    public function dueForWriting(\Carbon\CarbonInterface $day, \Carbon\CarbonInterface $until, int $limit): Collection
    {
        return $this->query()
            ->with('category')
            ->where('status', StoryStatus::Planned)
            ->whereDate('plan_date', $day->toDateString())
            ->where(fn ($q) => $q->whereNull('publish_at')->orWhere('publish_at', '<=', $until))
            ->orderByRaw('publish_at is null')
            ->orderBy('publish_at')
            ->orderByDesc('score')
            ->limit($limit)
            ->get();
    }

    public function skipPlannedBefore(\Carbon\CarbonInterface $day, string $reason): int
    {
        return $this->query()
            ->where('status', StoryStatus::Planned)
            ->whereDate('plan_date', '<', $day->toDateString())
            ->update(['status' => StoryStatus::Skipped, 'error' => $reason, 'updated_at' => now()]);
    }

    public function failStuckWriting(\Carbon\CarbonInterface $before, string $reason): int
    {
        return $this->query()
            ->where('status', StoryStatus::Writing)
            ->whereNotNull('plan_date')
            ->where('updated_at', '<', $before)
            ->update(['status' => StoryStatus::Failed, 'error' => $reason, 'updated_at' => now()]);
    }

    public function publishedSince(\Carbon\CarbonInterface $since, int $limit): Collection
    {
        return $this->query()
            ->with('article.category.parent')
            ->where('status', StoryStatus::Done)
            ->whereHas('article', fn ($q) => $q->live()->where('published_at', '>=', $since))
            ->orderByDesc('last_seen_at')
            ->limit($limit)
            ->get();
    }

    public function withUpdateProposals(): Collection
    {
        return $this->query()
            ->with('article')
            ->where('status', StoryStatus::Done)
            ->whereNotNull('notes->update')
            ->latest('updated_at')
            ->get();
    }

    public function countInLane(string $lane, \Carbon\CarbonInterface $day): int
    {
        return $this->query()
            ->where('lane', $lane)
            ->whereDate('plan_date', $day->toDateString())
            ->where('status', '!=', StoryStatus::Skipped)
            ->count();
    }

    public function risingSince(\Carbon\CarbonInterface $since, int $limit): Collection
    {
        return $this->query()
            ->where('status', StoryStatus::New)
            ->where('rising_at', '>=', $since)
            ->orderByDesc('growth')
            ->orderByDesc('score')
            ->limit($limit)
            ->get();
    }

    public function developingSince(\Carbon\CarbonInterface $before, string $lane): Collection
    {
        return $this->query()
            ->with('article')
            ->where('lane', $lane)
            ->whereHas('article', fn ($q) => $q->where('is_breaking', true)->where('published_at', '<', $before))
            ->get();
    }

    public function findByArticle(int $articleId): ?Story
    {
        return $this->query()->where('article_id', $articleId)->latest('id')->first();
    }
}
