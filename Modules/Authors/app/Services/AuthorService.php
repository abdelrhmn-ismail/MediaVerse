<?php

declare(strict_types=1);

namespace Modules\Authors\Services;

use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Modules\Authors\Models\Author;
use Modules\Authors\Repositories\Contracts\AuthorRepositoryInterface;
use Modules\Core\Support\Slugger;
use Modules\Seo\Services\SeoService;

class AuthorService
{
    public function __construct(
        protected AuthorRepositoryInterface $authors,
        protected SeoService $seo,
    ) {
    }

    public function create(array $data): Author
    {
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null ?: $data['name']);

        /** @var Author $author */
        $author = $this->authors->create(Arr::except($data, ['seo']));
        $this->seo->saveFor($author, $data['seo'] ?? null);

        return $author;
    }

    public function update(Author $author, array $data): Author
    {
        if (array_key_exists('slug', $data) || array_key_exists('name', $data)) {
            $data['slug'] = $this->uniqueSlug($data['slug'] ?? null ?: ($data['name'] ?? $author->name), $author->id);
        }

        /** @var Author $author */
        $author = $this->authors->update($author, Arr::except($data, ['seo']));
        $this->seo->saveFor($author, $data['seo'] ?? null);

        return $author;
    }

    /**
     * Authors with articles cannot be deleted (deactivate them instead).
     */
    public function delete(Author $author): void
    {
        if ($this->authors->hasArticles($author)) {
            throw ValidationException::withMessages(['author' => 'This author has articles. Deactivate the author instead, or move the articles first.']);
        }

        $this->authors->delete($author);
    }

    public function canDelete(Author $author): bool
    {
        return ! $this->authors->hasArticles($author);
    }

    public function uniqueSlug(string $text, ?int $exceptId = null): string
    {
        return Slugger::unique($text, fn (string $slug) => $this->authors->slugExists($slug, $exceptId));
    }
}
