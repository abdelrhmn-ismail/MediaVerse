<?php

declare(strict_types=1);

namespace Modules\Seo\Listeners;

use Modules\Articles\Models\Article;
use Modules\Seo\Repositories\Contracts\ArticleLinkRepositoryInterface;

/** A deleted-for-good article leaves no links behind. */
class ForgetArticleLinks
{
    public function handle(Article $article): void
    {
        if (tenant() !== null) {
            app(ArticleLinkRepositoryInterface::class)->forget($article->id);
        }
    }
}
