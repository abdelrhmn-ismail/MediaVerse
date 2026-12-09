<?php

declare(strict_types=1);

namespace Modules\Seo\Listeners;

use Illuminate\Support\Facades\Log;
use Modules\Articles\Models\Article;
use Modules\Seo\Services\InternalLinkService;
use Throwable;

/**
 * After an article is saved: its links are recorded; when it has just gone live, related older
 * articles link to it and it links to its topic pages. Never stops the save.
 */
class LinkArticle
{
    public function handle(Article $article): void
    {
        if (tenant() === null) {
            return;
        }

        try {
            $links = app(InternalLinkService::class);

            if ($article->wasRecentlyCreated || $article->wasChanged('body')) {
                $links->index($article);
            }

            $wentLive = $article->isLive() && ($article->wasRecentlyCreated || $article->wasChanged(['status', 'published_at']));

            if ($wentLive) {
                $links->published($article);
            }
        } catch (Throwable $e) {
            Log::warning('Internal links not updated for article '.$article->id.': '.$e->getMessage());
        }
    }
}
