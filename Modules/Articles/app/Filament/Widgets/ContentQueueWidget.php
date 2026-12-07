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
                    'heading' => 'Pending review',
                    'color' => '#6366f1',
                    'empty' => 'Nothing waiting for review.',
                    'rows' => $queues['pending']->map(fn (Article $a) => $row($a, 'submitted '.$a->updated_at?->diffForHumans()))->all(),
                ],
                [
                    'heading' => 'Drafts',
                    'color' => '#64748b',
                    'empty' => 'No drafts.',
                    'rows' => $queues['drafts']->map(fn (Article $a) => $row($a, 'edited '.$a->updated_at?->diffForHumans()))->all(),
                ],
                [
                    'heading' => 'Scheduled',
                    'color' => '#f59e0b',
                    'empty' => 'Nothing scheduled.',
                    'rows' => $queues['scheduled']->map(fn (Article $a) => $row($a, $a->published_at?->format('M j, H:i')))->all(),
                ],
                [
                    'heading' => 'Recently published',
                    'color' => '#10b981',
                    'empty' => 'Nothing published yet.',
                    'rows' => $queues['published']->map(fn (Article $a) => $row($a, $a->published_at?->diffForHumans().' · '.number_format($a->views_count).' views'))->all(),
                ],
            ],
            'createUrl' => ArticleResource::getUrl('create'),
        ];
    }
}
