<?php

declare(strict_types=1);

namespace Modules\Articles\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Analytics\Services\TrackingContext;
use Modules\Articles\Services\PublicContentService;
use Modules\Seo\Services\PageMetaService;

class TagController
{
    public function __invoke(Request $request, string $slug, PublicContentService $content, PageMetaService $meta, TrackingContext $tracking): View
    {
        $tag = $content->findTag($slug) ?? abort(404);
        $tracking->set('tag', $tag, $tag->name);

        $articles = $content->tagArticles($tag);

        return view('theme::pages.tag', [
            'tag' => $tag,
            'articles' => $articles,
            // The article count lets thin tag pages be kept out of search results (index rules).
            'meta' => $meta->tag($tag, max(1, (int) $request->query('page', '1')), $articles->total()),
        ]);
    }
}
