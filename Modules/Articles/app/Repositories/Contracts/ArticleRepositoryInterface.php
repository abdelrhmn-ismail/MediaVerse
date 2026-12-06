<?php

declare(strict_types=1);

namespace Modules\Articles\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Modules\Articles\Models\Article;
use Modules\Core\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<Article>
 */
interface ArticleRepositoryInterface extends RepositoryInterface
{
    public function slugExists(string $slug, ?int $exceptId = null): bool;

    /** @param list<int> $tagIds */
    public function syncTags(Article $article, array $tagIds): void;

    /** Scheduled articles whose time has come. @return Collection<int, Article> */
    public function dueScheduled(): Collection;

    public function restore(Article $article): void;

    public function incrementViews(int $articleId): void;

    public function countPublishedBetween(\Carbon\CarbonInterface $from, \Carbon\CarbonInterface $to): int;

    public function forceDelete(Article $article): void;
}
