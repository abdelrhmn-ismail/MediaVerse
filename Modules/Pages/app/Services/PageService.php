<?php

declare(strict_types=1);

namespace Modules\Pages\Services;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Articles\Repositories\Contracts\CategoryRepositoryInterface;
use Modules\Core\Support\SiteMedia;
use Modules\Core\Support\Slugger;
use Modules\Pages\Enums\MenuItemType;
use Modules\Pages\Enums\PageStatus;
use Modules\Pages\Enums\PageTemplate;
use Modules\Pages\Models\Page;
use Modules\Pages\Repositories\Contracts\MenuItemRepositoryInterface;
use Modules\Pages\Repositories\Contracts\PageRepositoryInterface;
use Modules\Seo\Services\RedirectService;
use Modules\Seo\Services\SeoService;

/**
 * Static pages of a site, shown at "/{slug}".
 *
 * Rules:
 * - The slug cannot be a reserved path (search, feed, newsletter, ...: config pages.reserved_slugs)
 *   or the slug of a category, because both would want the same URL. Among pages it is made unique.
 * - Published: live now (published_at = now if empty). Draft: not on the site.
 */
class PageService
{
    public function __construct(
        protected PageRepositoryInterface $pages,
        protected CategoryRepositoryInterface $categories,
        protected MenuItemRepositoryInterface $menuItems,
        protected SeoService $seo,
        protected RedirectService $redirects,
    ) {
    }

    /**
     * @param  array<string, mixed>  $data  form data; may contain "seo"
     */
    public function create(array $data): Page
    {
        $data['slug'] = $this->slugFor(($data['slug'] ?? null) ?: (string) ($data['title'] ?? ''));
        $data['template'] ??= PageTemplate::Default;
        $data = $this->prepare($data);

        /** @var Page $page */
        $page = $this->pages->create(Arr::except($data, ['seo']));
        $this->seo->saveFor($page, $data['seo'] ?? null);

        return $page;
    }

    public function update(Page $page, array $data): Page
    {
        if (array_key_exists('slug', $data) || array_key_exists('title', $data)) {
            $data['slug'] = $this->slugFor(($data['slug'] ?? null) ?: (string) ($data['title'] ?? $page->title), $page->id);
        }

        $data = $this->prepare($data, $page);
        $oldUrl = $page->published_at !== null ? $page->url() : null;
        $mediaBefore = SiteMedia::pathsIn($page->body);

        /** @var Page $page */
        $page = $this->pages->update($page, Arr::except($data, ['seo']));
        $this->seo->saveFor($page, $data['seo'] ?? null);

        // An image taken out of the text is deleted when nothing else uses it.
        SiteMedia::release(...array_diff($mediaBefore, SiteMedia::pathsIn($page->body)));

        // The slug of a page that was already public changed: keep old links working.
        if ($oldUrl !== null && $oldUrl !== $page->url()) {
            $this->redirects->moved($oldUrl, $page->url());
        }

        return $page;
    }

    public function publish(Page $page): Page
    {
        return $this->update($page, ['status' => PageStatus::Published]);
    }

    /** Deletes the page, the menu links that point to it and its images (when nothing else uses them). */
    public function delete(Page $page): void
    {
        $media = [...SiteMedia::pathsIn($page->body), ...$this->seo->imagesFor($page)];

        $this->menuItems->deleteLinksTo(MenuItemType::Page, $page->id);
        $this->pages->delete($page);

        SiteMedia::release(...$media);
    }

    /** A live page for the public site, or null. */
    public function findLive(string $slug): ?Page
    {
        return $this->pages->findLiveBySlug($slug);
    }

    public function isReserved(string $slug): bool
    {
        return in_array($slug, (array) config('pages.reserved_slugs', []), true);
    }

    /**
     * The slug to store: the wanted one, made unique among pages.
     * A reserved path or a category's slug is refused, so the editor picks another one.
     */
    public function slugFor(string $text, ?int $exceptId = null): string
    {
        $slug = Str::limit(Str::slug($text), 120, '');

        if ($slug === '') {
            throw ValidationException::withMessages(['slug' => 'Enter a title or a slug.']);
        }

        if ($this->isReserved($slug)) {
            throw ValidationException::withMessages(['slug' => "\"{$slug}\" is used by the site itself. Pick another slug."]);
        }

        if ($this->categories->slugExists($slug)) {
            throw ValidationException::withMessages(['slug' => "A category already uses \"{$slug}\". Pick another slug."]);
        }

        return Slugger::unique($slug, fn (string $candidate): bool => $this->pages->slugExists($candidate, $exceptId)
            || ($candidate !== $slug && ($this->isReserved($candidate) || $this->categories->slugExists($candidate))));
    }

    protected function prepare(array $data, ?Page $page = null): array
    {
        $status = $data['status'] ?? $page?->status ?? PageStatus::Draft;
        $status = $status instanceof PageStatus ? $status : PageStatus::from((string) $status);
        $data['status'] = $status;

        $publishedAt = array_key_exists('published_at', $data) ? $data['published_at'] : $page?->published_at;

        if ($status === PageStatus::Published && blank($publishedAt)) {
            $data['published_at'] = now();
        }

        return $data;
    }
}
