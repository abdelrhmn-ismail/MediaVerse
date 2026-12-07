<?php

declare(strict_types=1);

namespace Modules\Sites\Services;

use App\Models\Tenant;
use Modules\Articles\Filament\Resources\Articles\ArticleResource;
use Modules\Articles\Filament\Resources\Categories\CategoryResource;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Authors\Filament\Resources\Authors\AuthorResource;
use Modules\Authors\Models\Author;
use Modules\Sites\Repositories\Contracts\SiteContentSearchRepositoryInterface;
use Modules\Sites\Repositories\Contracts\SiteRepositoryInterface;

/**
 * Admin search across every site's database: articles, categories and authors.
 * Each result links straight into that site's dashboard (admin/site/{site}/...).
 */
class SiteSearchService
{
    public const PER_TYPE = 5;

    public function __construct(
        protected SiteRepositoryInterface $sites,
        protected SiteContentSearchRepositoryInterface $content,
    ) {
    }

    /**
     * @return list<array{site: string, name: string, results: list<array{type: string, label: string, detail: ?string, url: string}>}>
     */
    public function search(string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [];
        }

        $term = mb_substr($term, 0, 100);
        $groups = [];

        tenancy()->runForMultiple($this->sites->allWithDomains()->modelKeys(), function (Tenant $site) use ($term, &$groups): void {
            $results = array_merge(
                $this->content->articlesByTitle($term, self::PER_TYPE)->map(fn (Article $a) => [
                    'type' => 'Article',
                    'label' => $a->title,
                    'detail' => $a->category?->fullName().' · '.$a->status->getLabel(),
                    'url' => ArticleResource::getUrl('edit', ['record' => $a->id], panel: 'site', tenant: $site),
                ])->all(),
                $this->content->categoriesByName($term, self::PER_TYPE)->map(fn (Category $c) => [
                    'type' => 'Category',
                    'label' => $c->fullName(),
                    'detail' => null,
                    'url' => CategoryResource::getUrl('edit', ['record' => $c->id], panel: 'site', tenant: $site),
                ])->all(),
                $this->content->authorsByName($term, self::PER_TYPE)->map(fn (Author $a) => [
                    'type' => 'Author',
                    'label' => $a->name,
                    'detail' => $a->job_title,
                    'url' => AuthorResource::getUrl('edit', ['record' => $a->id], panel: 'site', tenant: $site),
                ])->all(),
            );

            if ($results !== []) {
                $groups[] = ['site' => (string) $site->id, 'name' => (string) $site->name, 'results' => $results];
            }
        });

        return $groups;
    }
}
