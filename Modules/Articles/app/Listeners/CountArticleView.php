<?php

declare(strict_types=1);

namespace Modules\Articles\Listeners;

use Modules\Analytics\Events\PageViewRecorded;
use Modules\Articles\Models\Article;
use Modules\Articles\Services\ArticleService;

/**
 * Keeps articles.views_count in step with the recorded page views.
 */
class CountArticleView
{
    public function __construct(protected ArticleService $articles)
    {
    }

    public function handle(PageViewRecorded $event): void
    {
        if ($event->viewableId === null || $event->viewableType !== (new Article)->getMorphClass()) {
            return;
        }

        $this->articles->recordView((int) $event->viewableId);
    }
}
