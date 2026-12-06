<?php

declare(strict_types=1);

namespace Modules\Analytics\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Modules\Analytics\Data\PageViewData;
use Modules\Analytics\Services\TrackingService;

/**
 * Records one page view. Dispatched from TrackPageView in the site's tenancy;
 * stancl's QueueTenancyBootstrapper restores that tenancy when it runs on a worker.
 */
class RecordPageView implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public PageViewData $data)
    {
    }

    public function handle(TrackingService $tracking): void
    {
        $tracking->record($this->data);
    }
}
