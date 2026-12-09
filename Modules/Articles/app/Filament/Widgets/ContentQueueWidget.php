<?php

declare(strict_types=1);

namespace Modules\Articles\Filament\Widgets;

use Filament\Widgets\Widget;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Articles\Models\Article;
use Modules\Articles\Services\ContentOpsService;

/**
 * Selected site: drafts to finish, what goes live next, and what was just published.
 */
class ContentQueueWidget extends Widget
{
    protected static bool $isDiscovered = false;

    protected string $view = 'articles::filament.widgets.content-queue';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return tenancy()->initialized;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $queues = app(ContentOpsService::class)->queues();
        $row = fn (Article $article, ?string $meta) => [
            'title' => $article->title,
            'meta' => $meta,
            'url' => ArticleResource::getUrl('edit', ['record' => $article->id]),
        ];

        return [
            'columns' => [
                [
                    'heading' => __('articles.content_queue.pending'),
                    'color' => '#6366f1',
                    'empty' => __('articles.content_queue.pending_empty'),
                    'rows' => $queues['pending']->map(fn (Article $a) => $row($a, __('articles.content_queue.submitted', ['time' => $a->updated_at?->diffForHumans()])))->all(),
                ],
                [
                    'heading' => __('articles.content_queue.drafts'),
                    'color' => '#64748b',
                    'empty' => __('articles.content_queue.drafts_empty'),
                    'rows' => $queues['drafts']->map(fn (Article $a) => $row($a, __('articles.content_queue.edited', ['time' => $a->updated_at?->diffForHumans()])))->all(),
                ],
                [
                    'heading' => __('articles.content_queue.scheduled'),
                    'color' => '#f59e0b',
                    'empty' => __('articles.content_queue.scheduled_empty'),
                    'rows' => $queues['scheduled']->map(fn (Article $a) => $row($a, $a->published_at?->translatedFormat('j M, H:i')))->all(),
                ],
                [
                    'heading' => __('articles.content_queue.published'),
                    'color' => '#10b981',
                    'empty' => __('articles.content_queue.published_empty'),
                    'rows' => $queues['published']->map(fn (Article $a) => $row($a, $a->published_at?->diffForHumans().' · '.__('articles.content_queue.views', ['count' => number_format($a->views_count)])))->all(),
                ],
            ],
            'createUrl' => ArticleResource::getUrl('create'),
        ];
    }
}
