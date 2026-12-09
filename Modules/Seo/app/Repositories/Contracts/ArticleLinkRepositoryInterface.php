<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Contracts;

/**
 * Internal links between articles (no BaseRepository: rows have no id).
 */
interface ArticleLinkRepositoryInterface
{
    /**
     * The articles this article links to, replacing what was saved before.
     *
     * @param  list<int>  $toIds
     */
    public function replaceFor(int $fromId, array $toIds): void;

    /** @return list<int> ids of the articles that link to this one */
    public function linkersOf(int $toId): array;

    /** Live articles no live article links to. */
    public function countOrphans(): int;

    /** Live articles with at least one link from a live article. */
    public function countLinked(): int;

    /** Removes every link from and to an article. */
    public function forget(int $articleId): void;
}
