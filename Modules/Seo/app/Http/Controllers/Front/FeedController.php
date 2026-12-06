<?php

declare(strict_types=1);

namespace Modules\Seo\Http\Controllers\Front;

use Illuminate\Http\Response;
use Modules\Seo\Services\FeedService;

/** RSS feeds: /feed and /feed/{category path}. */
class FeedController
{
    public function __construct(protected FeedService $feeds)
    {
    }

    public function site(): Response
    {
        return $this->rss($this->feeds->site());
    }

    public function category(string $path): Response
    {
        return $this->rss($this->feeds->category($path));
    }

    protected function rss(?string $content): Response
    {
        abort_if($content === null, 404);

        return response($content, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
