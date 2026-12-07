<?php

declare(strict_types=1);

namespace Modules\Seo\Http\Controllers\Front;

use Illuminate\Http\Response;
use Modules\Seo\Services\IndexNowService;

/** /{key}.txt: proves to IndexNow engines that the site owns the URLs it submits. */
class IndexNowKeyController
{
    public function __invoke(string $key, IndexNowService $indexNow): Response
    {
        abort_unless($indexNow->isKey($key), 404);

        return response($key, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
