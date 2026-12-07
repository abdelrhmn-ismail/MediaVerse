<?php

declare(strict_types=1);

namespace Modules\Pages\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Pages\Models\Page;

/**
 * @extends RepositoryInterface<Page>
 */
interface PageRepositoryInterface extends RepositoryInterface
{
    public function slugExists(string $slug, ?int $exceptId = null): bool;

    /** A live page by its slug, with its SEO data. */
    public function findLiveBySlug(string $slug): ?Page;

    /** Live pages with their SEO data, for the sitemap. @return Collection<int, Page> */
    public function liveForSitemap(): Collection;

    /** Live pages by id (menu links), keyed by id. @return Collection<int, Page> */
    public function liveByIds(array $ids): Collection;

    /** Every page as id => title, for pickers in the admin. @return array<int, string> */
    public function titles(): array;

    public function isEmpty(): bool;
}
