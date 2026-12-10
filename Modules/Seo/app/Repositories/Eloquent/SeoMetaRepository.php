<?php

declare(strict_types=1);

namespace Modules\Seo\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Articles\Models\Article;
use Modules\Seo\Models\SeoMeta;
use Modules\Seo\Repositories\Contracts\SeoMetaRepositoryInterface;

class SeoMetaRepository implements SeoMetaRepositoryInterface
{
    public function findFor(Model $seoable): ?SeoMeta
    {
        return $seoable->seo()->first();
    }

    public function saveFor(Model $seoable, array $attributes): SeoMeta
    {
        $seo = $seoable->seo()->firstOrNew();
        $seo->fill($attributes)->save();

        $seoable->setRelation('seo', $seo);

        return $seo;
    }

    public function scoreableItems(): iterable
    {
        return Article::query()->with('category.parent')->lazyById(200);
    }

    public function healthSummary(int $minWords, int $poorBelow): array
    {
        $articles = fn (): Builder => Article::query()
            ->leftJoin('seo_meta', fn ($join) => $join->on('seo_meta.seoable_id', '=', 'articles.id')->where('seo_meta.seoable_type', (new Article)->getMorphClass()));

        $duplicates = Article::query()
            ->selectRaw('COUNT(*) total')
            ->groupBy('title')
            ->havingRaw('COUNT(*) > 1')
            ->pluck('total')
            ->sum();

        $average = $articles()->avg('seo_meta.seo_score');

        return [
            'articles' => Article::query()->count(),
            'average' => $average !== null ? (int) round((float) $average) : null,
            'poor' => $articles()->where('seo_meta.seo_score', '<', $poorBelow)->count(),
            'missing_description' => $articles()->whereNull('seo_meta.meta_description')->where(fn ($q) => $q->whereNull('articles.excerpt')->orWhere('articles.excerpt', ''))->count(),
            'missing_keyword' => $articles()->whereNull('seo_meta.focus_keyword')->count(),
            'missing_alt' => Article::query()->whereNotNull('featured_image')->where(fn ($q) => $q->whereNull('featured_image_alt')->orWhere('featured_image_alt', ''))->count(),
            'duplicate_titles' => (int) $duplicates,
            'thin' => Article::query()->where('word_count', '<', $minWords)->count(),
        ];
    }

    public function weakLiveArticleIds(int $below, array $except, int $limit): array
    {
        return Article::query()
            ->live()
            ->leftJoin('seo_meta', fn ($join) => $join->on('seo_meta.seoable_id', '=', 'articles.id')->where('seo_meta.seoable_type', (new Article)->getMorphClass()))
            ->whereRaw('COALESCE(seo_meta.seo_score, 0) < ?', [$below])
            ->when($except !== [], fn (Builder $q) => $q->whereNotIn('articles.id', $except))
            ->orderByRaw('COALESCE(seo_meta.seo_score, 0)')
            ->orderByDesc('articles.views_count')
            ->limit($limit)
            ->pluck('articles.id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }
}
