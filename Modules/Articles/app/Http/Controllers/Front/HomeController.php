<?php

declare(strict_types=1);

namespace Modules\Articles\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Modules\Analytics\Services\TrackingContext;
use Modules\Articles\Services\PublicContentService;
use Modules\Seo\Services\PageMetaService;

class HomeController
{
    public function __invoke(PublicContentService $content, PageMetaService $meta, TrackingContext $tracking): View
    {
        $tracking->set('home');

        return view('theme::pages.home', $content->home() + ['meta' => $meta->home()]);
    }
}
