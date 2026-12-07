<?php

declare(strict_types=1);

namespace Modules\Analytics\Listeners;

use Illuminate\Http\Request;
use Modules\Analytics\Enums\EventType;
use Modules\Analytics\Services\TrackingConsent;
use Modules\Analytics\Services\TrackingService;
use Modules\Core\Events\GoalReached;

/**
 * Records a goal reached on a public site (newsletter sign-up, comment) for the reader's visit.
 * Actions taken in the admin (central domain) or from the console are not goals.
 */
class RecordGoal
{
    public function __construct(
        protected TrackingService $tracking,
        protected TrackingConsent $consent,
        protected Request $request,
    ) {
    }

    public function handle(GoalReached $event): void
    {
        $goal = EventType::tryFrom($event->goal);

        if ($goal === null || (app()->runningInConsole() && ! app()->runningUnitTests())) {
            return;
        }

        if (in_array($this->request->getHost(), (array) config('tenancy.central_domains', []), true) || ! $this->consent->allows($this->request)) {
            return;
        }

        $cookie = $this->request->cookie((string) config('analytics.visitor_cookie'));

        $this->tracking->recordServerGoal(
            $goal,
            is_string($cookie) ? $cookie : null,
            $this->request->ip(),
            (string) $this->request->userAgent(),
            $event->subjectType,
            $event->subjectId,
        );
    }
}
