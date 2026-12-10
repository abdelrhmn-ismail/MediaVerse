<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Contracts;

use Illuminate\Database\Eloquent\Model;
use Modules\Seo\Models\SeoMeta;

interface SeoMetaRepositoryInterface
{
    public function findFor(Model $seoable): ?SeoMeta;

    public function saveFor(Model $seoable, array $attributes): SeoMeta;

    /**
     * Every article of the current site (not trashed), one at a time.
     *
     * @return iterable<int, Model>
     */
    public function scoreableItems(): iterable;

    /**
     * SEO health numbers of the current site's articles.
     *
     * @return array{articles: int, average: ?int, poor: int, missing_description: int, missing_keyword: int, missing_alt: int, duplicate_titles: int, thin: int}
     */
    public function healthSummary(int $minWords, int $poorBelow): array;

    /**
     * Live articles with the lowest SEO score under $below (not scored yet counts as 0), worst first.
     *
     * @param  list<int>  $except
     * @return list<int>
     */
    public function weakLiveArticleIds(int $below, array $except, int $limit): array;
}
