<?php

declare(strict_types=1);

namespace Modules\Seo\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Modules\Seo\Services\IndexNowService;

/**
 * Sends URLs of one site to IndexNow. Dispatched inside the site's tenancy, so it runs
 * inside it too (stancl's QueueTenancyBootstrapper).
 */
class SubmitToIndexNow implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    /** @param  list<string>  $urls  absolute URLs */
    public function __construct(public array $urls)
    {
    }

    public function handle(IndexNowService $indexNow): void
    {
        $indexNow->submit($this->urls);
    }
}
