<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use Illuminate\Database\Eloquent\Model;

/**
 * What the current page is, set by front controllers:
 *
 *   app(TrackingContext::class)->set('article', $article, $article->title);
 *
 * Registered as a scoped singleton (one per request).
 */
class TrackingContext
{
    protected ?string $pageType = null;

    protected ?Model $viewable = null;

    protected ?string $title = null;

    protected bool $skip = false;

    public function set(string $pageType, ?Model $viewable = null, ?string $title = null): void
    {
        $this->pageType = $pageType;
        $this->viewable = $viewable;
        $this->title = $title;
    }

    /** Do not record the current request (e.g. previews). */
    public function skip(): void
    {
        $this->skip = true;
    }

    public function shouldSkip(): bool
    {
        return $this->skip;
    }

    /**
     * @return array{page_type: ?string, viewable_type: ?string, viewable_id: int|string|null, title: ?string}
     */
    public function toArray(): array
    {
        return [
            'page_type' => $this->pageType,
            'viewable_type' => $this->viewable?->getMorphClass(),
            'viewable_id' => $this->viewable?->getKey(),
            'title' => $this->title,
        ];
    }
}
