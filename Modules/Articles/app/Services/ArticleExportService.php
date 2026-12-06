<?php

declare(strict_types=1);

namespace Modules\Articles\Services;

use Modules\Articles\Models\Article;
use Modules\Articles\Repositories\Contracts\ArticleRepositoryInterface;
use Modules\Core\Support\CsvExport;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV export of the current site's articles.
 */
class ArticleExportService
{
    public const HEADERS = ['ID', 'Title', 'Status', 'Category', 'Author', 'Published at', 'Views', 'SEO score', 'URL'];

    public function __construct(protected ArticleRepositoryInterface $articles)
    {
    }

    public function csv(): StreamedResponse
    {
        $site = tenant();
        $rows = (function () use ($site): \Generator {
            foreach ($this->articles->allForExport() as $article) {
                /** @var Article $article */
                yield [
                    $article->id,
                    $article->title,
                    $article->status,
                    $article->category?->fullName(),
                    $article->author?->name,
                    $article->published_at,
                    $article->views_count,
                    $article->seo?->seo_score,
                    $site ? $site->url($article->url()) : $article->url(),
                ];
            }
        })();

        return CsvExport::stream('articles-'.($site?->getTenantKey() ?? 'site').'-'.now()->format('Y-m-d').'.csv', $rows, self::HEADERS);
    }
}
