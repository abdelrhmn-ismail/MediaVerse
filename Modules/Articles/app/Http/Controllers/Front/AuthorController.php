<?php

declare(strict_types=1);

namespace Modules\Articles\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Analytics\Services\TrackingContext;
use Modules\Articles\Services\PublicContentService;
use Modules\Seo\Services\PageMetaService;

class AuthorController
{
    public function __invoke(Request $request, string $slug, PublicContentService $content, PageMetaService $meta, TrackingContext $tracking): View
    {
        $author = $content->findAuthor($slug) ?? abort(404);
        $tracking->set('author', $author, $author->name);

        return view('theme::pages.author', [
            'author' => $author,
            'articles' => $content->authorArticles($author),
            'meta' => $meta->author($author, max(1, (int) $request->query('page', '1'))),
        ]);
    }
}
