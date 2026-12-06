<?php

declare(strict_types=1);

namespace Modules\Sites\Repositories\Contracts;

use Illuminate\Support\Collection;

/**
 * Searches the content of the current site (tenancy must be initialized).
 */
interface SiteContentSearchRepositoryInterface
{
    /** @return Collection<int, \Modules\Articles\Models\Article> articles whose title matches, newest first */
    public function articlesByTitle(string $term, int $limit): Collection;

    /** @return Collection<int, \Modules\Articles\Models\Category> */
    public function categoriesByName(string $term, int $limit): Collection;

    /** @return Collection<int, \Modules\Authors\Models\Author> */
    public function authorsByName(string $term, int $limit): Collection;
}
