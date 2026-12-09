<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Eloquent;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Newsroom\Models\Event;
use Modules\Newsroom\Repositories\Contracts\EventRepositoryInterface;

/**
 * @extends BaseRepository<Event>
 */
class EventRepository extends BaseRepository implements EventRepositoryInterface
{
    protected string $model = Event::class;

    public function between(CarbonInterface $from, CarbonInterface $until): Collection
    {
        return $this->query()->whereBetween('starts_at', [$from, $until])->orderBy('starts_at')->get();
    }

    public function needingPreview(CarbonInterface $from, CarbonInterface $until): Collection
    {
        return $this->query()
            ->whereBetween('starts_at', [$from, $until])
            ->where('write_preview', true)
            ->whereNull('preview_story_id')
            ->orderBy('starts_at')
            ->get();
    }

    public function needingResult(CarbonInterface $from, CarbonInterface $until): Collection
    {
        return $this->query()
            ->whereBetween('starts_at', [$from, $until])
            ->where('write_result', true)
            ->whereNull('result_story_id')
            ->orderBy('starts_at')
            ->get();
    }

    public function findByExternalId(string $externalId): ?Event
    {
        return $this->query()->where('external_id', $externalId)->first();
    }
}
