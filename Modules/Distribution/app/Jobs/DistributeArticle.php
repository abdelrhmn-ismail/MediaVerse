<?php

declare(strict_types=1);

namespace Modules\Distribution\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Modules\Distribution\Services\DistributionService;

/**
 * Sends the pending posts of one article. Dispatched inside the site's tenancy, so it runs inside
 * it too (stancl's QueueTenancyBootstrapper). Failures are kept on the post rows ("Post again").
 */
class DistributeArticle implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public int $articleId)
    {
    }

    public function handle(DistributionService $distribution): void
    {
        $distribution->send($this->articleId);
    }
}
