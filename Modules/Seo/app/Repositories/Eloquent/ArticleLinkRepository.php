<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Modules\Articles\Models\Article;
use Modules\Seo\Models\ArticleLink;
use Modules\Seo\Repositories\Contracts\ArticleLinkRepositoryInterface;

class ArticleLinkRepository implements ArticleLinkRepositoryInterface
{
    public function replaceFor(int $fromId, array $toIds): void
    {
        ArticleLink::query()->where('from_article_id', $fromId)->delete();

        $rows = array_map(static fn (int $to): array => ['from_article_id' => $fromId, 'to_article_id' => $to], array_values(array_unique(array_diff($toIds, [$fromId]))));

        if ($rows !== []) {
            ArticleLink::query()->insert($rows);
        }
    }

    public function linkersOf(int $toId): array
    {
        return ArticleLink::query()->where('to_article_id', $toId)->pluck('from_article_id')->map(static fn ($id): int => (int) $id)->all();
    }

    public function countOrphans(): int
    {
        return self::orphans(Article::query()->live())->count();
    }

    public function countLinked(): int
    {
        return Article::query()->live()->whereExists(self::linkedFromLive())->count();
    }

    public function forget(int $articleId): void
    {
        ArticleLink::query()->where('from_article_id', $articleId)->orWhere('to_article_id', $articleId)->delete();
    }

    /**
     * Narrows an article query to the ones no live article links to (also used by the report's table).
     *
     * @param  Builder<Article>  $query
     * @return Builder<Article>
     */
    public static function orphans(Builder $query): Builder
    {
        return $query->whereNotExists(self::linkedFromLive());
    }

    protected static function linkedFromLive(): \Closure
    {
        return static function ($q): void {
            $q->selectRaw('1')
                ->from('article_links')
                ->join('articles as linking', 'linking.id', '=', 'article_links.from_article_id')
                ->whereColumn('article_links.to_article_id', 'articles.id')
                ->where('linking.status', \Modules\Articles\Enums\ArticleStatus::Published->value)
                ->where('linking.published_at', '<=', now())
                ->whereNull('linking.deleted_at');
        };
    }
}
