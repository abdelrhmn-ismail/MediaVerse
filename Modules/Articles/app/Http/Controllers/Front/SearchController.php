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
        $articles = $content->search($query);

        // Internal search report: the term and its result count (first page only, not when paging).
        if ($articles !== null && $articles->currentPage() === 1) {
            $tracking->search($query, $articles->total());
        }

        return view('theme::pages.search', [
            'query' => $query,
            'articles' => $articles,
            'meta' => $meta->search($query),
        ]);
    }
}
