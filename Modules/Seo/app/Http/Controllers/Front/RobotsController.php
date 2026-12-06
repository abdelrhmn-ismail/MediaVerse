<?php

declare(strict_types=1);

namespace Modules\Seo\Http\Controllers\Front;

use Illuminate\Http\Response;
use Modules\Seo\Services\RobotsService;

/** robots.txt of the current site. */
class RobotsController
{
    public function __invoke(RobotsService $robots): Response
    {
        return response($robots->content(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
