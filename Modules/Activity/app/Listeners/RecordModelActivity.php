<?php

declare(strict_types=1);

namespace Modules\Activity\Listeners;

use Illuminate\Database\Eloquent\Model;
use Modules\Activity\Services\ActivityService;

/**
 * Called for the Eloquent events (created, updated, deleted, restored) of the
 * logged models (config activity.models). Registered in ActivityServiceProvider.
 */
class RecordModelActivity
{
    public const EVENTS = ['created', 'updated', 'deleted', 'restored'];

    public function __construct(protected ActivityService $activity)
    {
    }

    public function handle(string $event, Model $model): void
    {
        $this->activity->record($event, $model, auth()->user());
    }
}
