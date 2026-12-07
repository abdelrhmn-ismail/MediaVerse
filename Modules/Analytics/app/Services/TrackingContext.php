<?php

declare(strict_types=1);

namespace Modules\Analytics\Services;

use Illuminate\Database\Eloquent\Model;

/**
 * What the current page is, set by front controllers:
 *
 *   app(TrackingContext::class)->set('article', $article, $article->title);
 *   app(TrackingContext::class)->search($term, $results->total());
 *
 * Registered as a scoped singleton (one per request).
 */
class TrackingContext
{
    protected ?string $pageType = null;

    protected ?Model $viewable = null;

    protected ?string $title = null;

    protected bool $skip = false;

    protected ?string $searchTerm = null;

    protected ?int $searchResults = null;

    public function set(string $pageType, ?Model $viewable = null, ?string $title = null): void
    {
        $this->pageType = $pageType;
        $this->viewable = $viewable;
        $this->title = $title;
    }

    /**
     * The page is an internal search: the term and how many results it found
     * (recorded as a "search" event with the page view).
     */
    public function search(string $term, int $results): void
    {
        $this->searchTerm = $term;
        $this->searchResults = max(0, $results);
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
     * @return array{page_type: ?string, viewable_type: ?string, viewable_id: int|string|null, title: ?string, search_term: ?string, search_results: ?int}
     */
    public function toArray(): array
    {
        return [
            'page_type' => $this->pageType,
            'viewable_type' => $this->viewable?->getMorphClass(),
            'viewable_id' => $this->viewable?->getKey(),
            'title' => $this->title,
            'search_term' => $this->searchTerm,
            'search_results' => $this->searchResults,
        ];
    }
}
