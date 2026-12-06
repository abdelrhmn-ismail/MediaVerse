<?php

declare(strict_types=1);

namespace Modules\Articles\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Analytics\Services\TrackingContext;
use Modules\Articles\Services\PublicContentService;
use Modules\Seo\Services\PageMetaService;

class SearchController
{
    public function __invoke(Request $request, PublicContentService $content, PageMetaService $meta, TrackingContext $tracking): View
    {
        $query = trim((string) $request->query('q', ''));
        $tracking->set('search', null, $query === '' ? 'Search' : "Search: {$query}");

        return view('theme::pages.search', [
            'query' => $query,
            'articles' => $content->search($query),
            'meta' => $meta->search($query),
        ]);
    }
}
