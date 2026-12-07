<?php

declare(strict_types=1);

namespace Modules\Pages\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Analytics\Services\TrackingContext;
use Modules\Articles\Http\Controllers\Front\PathController;
use Modules\Pages\Services\PageService;
use Modules\Seo\Services\PageMetaService;

/**
 * Static pages at "/{slug}" ("/about"). One-segment paths are shared with main categories
 * ("/crypto"): a live page is shown first, anything else goes on to the category / article
 * controller. Page slugs can never equal a category slug (PageService), so both always work.
 */
class PageController
{
    public function __invoke(Request $request, string $slug, PageService $pages, PageMetaService $meta, TrackingContext $tracking): View|RedirectResponse
    {
        $page = $pages->findLive($slug);

        if ($page === null) {
            return app()->call([app(PathController::class), '__invoke'], ['path' => $slug]);
        }

        $tracking->set('page', $page, $page->title);

        return view('theme::pages.page', [
            'page' => $page,
            'meta' => $meta->sitePage($page),
        ]);
    }
}
