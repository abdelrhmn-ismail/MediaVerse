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

    /** @var array{type: ?string, id: int|string|null}|null what restore() brought back (a cached page has no model) */
    protected ?array $restoredViewable = null;

    public function set(string $pageType, ?Model $viewable = null, ?string $title = null): void
    {
        $this->pageType = $pageType;
        $this->viewable = $viewable;
        $this->restoredViewable = null;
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
     * Brings back what a page set when it was built: a page served from the page cache
     * (Sites' ServeCachedPage) runs no controller, but its view is still recorded for the right page.
     *
     * @param  array<string, mixed>  $context  a toArray() result
     */
    public function restore(array $context): void
    {
        $this->pageType = isset($context['page_type']) ? (string) $context['page_type'] : null;
        $this->viewable = null;
        $this->restoredViewable = ['type' => $context['viewable_type'] ?? null, 'id' => $context['viewable_id'] ?? null];
        $this->title = isset($context['title']) ? (string) $context['title'] : null;
        $this->searchTerm = isset($context['search_term']) ? (string) $context['search_term'] : null;
        $this->searchResults = isset($context['search_results']) ? (int) $context['search_results'] : null;
    }

    /**
     * @return array{page_type: ?string, viewable_type: ?string, viewable_id: int|string|null, title: ?string, search_term: ?string, search_results: ?int}
     */
    public function toArray(): array
    {
        return [
            'page_type' => $this->pageType,
            'viewable_type' => $this->viewable?->getMorphClass() ?? $this->restoredViewable['type'] ?? null,
            'viewable_id' => $this->viewable?->getKey() ?? $this->restoredViewable['id'] ?? null,
            'title' => $this->title,
            'search_term' => $this->searchTerm,
            'search_results' => $this->searchResults,
        ];
    }
}
