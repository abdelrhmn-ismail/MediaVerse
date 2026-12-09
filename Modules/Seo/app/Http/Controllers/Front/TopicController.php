<?php

declare(strict_types=1);

namespace Modules\Seo\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Analytics\Services\TrackingContext;
use Modules\Seo\Services\PageMetaService;
use Modules\Seo\Services\TopicService;

class TopicController
{
    public function __invoke(Request $request, string $slug, TopicService $topics, PageMetaService $meta, TrackingContext $tracking): View
    {
        $topic = $topics->findActive($slug) ?? abort(404);
        $tracking->set('topic', $topic, $topic->name);

        $articles = $topics->articles($topic);

        return view('theme::pages.topic', [
            'topic' => $topic,
            'quote' => $topics->quote($topic),
            'articles' => $articles,
            // Thin topics stay out of search results until they have enough articles.
            'meta' => $meta->topic($topic, max(1, (int) $request->query('page', '1')), $articles->total() >= TopicService::MIN_ARTICLES),
        ]);
    }
}
