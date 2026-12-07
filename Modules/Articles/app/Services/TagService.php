<?php

declare(strict_types=1);

namespace Modules\Articles\Services;

use Illuminate\Support\Arr;
use Modules\Articles\Models\Tag;
use Modules\Articles\Repositories\Contracts\TagRepositoryInterface;
use Modules\Core\Support\SiteMedia;
use Modules\Core\Support\Slugger;
use Modules\Seo\Services\SeoService;

class TagService
{
    public function __construct(
        protected TagRepositoryInterface $tags,
        protected SeoService $seo,
    ) {
    }

    public function create(array $data): Tag
    {
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: $data['name']);

        /** @var Tag $tag */
        $tag = $this->tags->create(Arr::except($data, ['seo']));
        $this->seo->saveFor($tag, $data['seo'] ?? null);

        return $tag;
    }

    public function update(Tag $tag, array $data): Tag
    {
        if (array_key_exists('slug', $data) || array_key_exists('name', $data)) {
            $data['slug'] = $this->uniqueSlug(($data['slug'] ?? null) ?: ($data['name'] ?? $tag->name), $tag->id);
        }

        /** @var Tag $tag */
        $tag = $this->tags->update($tag, Arr::except($data, ['seo']));
        $this->seo->saveFor($tag, $data['seo'] ?? null);

        return $tag;
    }

    public function delete(Tag $tag): void
    {
        $images = $this->seo->imagesFor($tag);

        $this->tags->delete($tag);

        SiteMedia::release(...$images); // its share images, when nothing else uses them
    }

    public function uniqueSlug(string $text, ?int $exceptId = null): string
    {
        return Slugger::unique($text, fn (string $slug) => $this->tags->slugExists($slug, $exceptId));
    }
}
