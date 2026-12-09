<?php

declare(strict_types=1);

namespace Modules\Newsroom\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Newsroom\Models\Event;

/**
 * @extends RepositoryInterface<Event>
 */
interface EventRepositoryInterface extends RepositoryInterface
{
    /** Events between two times, soonest first. @return Collection<int, Event> */
    public function between(CarbonInterface $from, CarbonInterface $until): Collection;

    /** Events in the window that want a preview and have none yet. @return Collection<int, Event> */
    public function needingPreview(CarbonInterface $from, CarbonInterface $until): Collection;

    /** Events that started in the window, want a news piece and have none yet. @return Collection<int, Event> */
    public function needingResult(CarbonInterface $from, CarbonInterface $until): Collection;

    public function findByExternalId(string $externalId): ?Event;
}
