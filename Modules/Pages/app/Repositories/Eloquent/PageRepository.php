<?php

declare(strict_types=1);

namespace Modules\Pages\Repositories\Eloquent;

use Illuminate\Database\Eloquent\Collection;
use Modules\Core\Repositories\Eloquent\BaseRepository;
use Modules\Pages\Models\Page;
use Modules\Pages\Repositories\Contracts\PageRepositoryInterface;

/**
 * @extends BaseRepository<Page>
 */
class PageRepository extends BaseRepository implements PageRepositoryInterface
{
    protected string $model = Page::class;

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return $this->query()
            ->where('slug', $slug)
            ->when($exceptId, fn ($query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    public function findLiveBySlug(string $slug): ?Page
    {
        return $this->query()->live()->where('slug', $slug)->with('seo')->first();
    }

    public function liveForSitemap(): Collection
    {
        return $this->query()->live()->with('seo')->orderBy('title')->get();
    }

    public function liveByIds(array $ids): Collection
    {
        if ($ids === []) {
            return new Collection;
        }

        return $this->query()->live()->whereKey($ids)->get()->keyBy('id');
    }

    public function titles(): array
    {
        return $this->query()->orderBy('title')->pluck('title', 'id')->all();
    }

    public function isEmpty(): bool
    {
        return ! $this->query()->exists();
    }
}
