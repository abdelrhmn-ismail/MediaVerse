<?php

declare(strict_types=1);

namespace Modules\Articles\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Analytics\Services\TrackingContext;
use Modules\Articles\Services\PublicContentService;
use Modules\Seo\Services\PageMetaService;

/**
 * Category pages ("/crypto", "/crypto/bitcoin") and article pages ("/crypto/bitcoin/{slug}").
 */
class PathController
{
    public function __invoke(Request $request, string $path, PublicContentService $content, PageMetaService $meta, TrackingContext $tracking): View|RedirectResponse
    {
        $found = $content->resolvePath($path);

        abort_if($found === null, 404);

        if ($found['type'] === 'article') {
            $article = $found['article'];

            // The category changed since the link was shared: send visitors and search engines to the new URL.
            if ($found['redirect'] !== null) {
                return redirect($found['redirect'], 301);
            }

            $tracking->set('article', $article, $article->title);

            return view('theme::pages.article', ['article' => $article, 'meta' => $meta->article($article)] + $content->articleExtras($article));
        }

        $category = $found['category'];
        $tracking->set('category', $category, $category->name);

        return view('theme::pages.category', [
            'category' => $category,
            'articles' => $content->categoryArticles($category),
            'meta' => $meta->category($category, max(1, (int) $request->query('page', '1'))),
        ]);
    }
}
