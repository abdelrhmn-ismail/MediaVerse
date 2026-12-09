<?php

declare(strict_types=1);

namespace Modules\Distribution\Listeners;

use Illuminate\Support\Facades\Log;
use Modules\Articles\Models\Article;
use Modules\Distribution\Services\DistributionService;
use Throwable;

/**
 * After an article is saved: when it has just gone live (or just became "Developing"), a post per
 * switched-on channel is queued. Never stops the save.
 */
class QueueDistribution
{
    public function handle(Article $article): void
    {
        if (tenant() === null) {
            return;
        }

        try {
            app(DistributionService::class)->articleSaved($article);
        } catch (Throwable $e) {
            Log::warning('Distribution not queued for article '.$article->id.': '.$e->getMessage());
        }
    }
}
