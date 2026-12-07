<?php

declare(strict_types=1);

namespace Modules\Media\Repositories\Contracts;

use Illuminate\Support\Collection;
use Modules\Core\Repositories\Contracts\RepositoryInterface;
use Modules\Media\Models\Media;

/**
 * @extends RepositoryInterface<Media>
 */
interface MediaRepositoryInterface extends RepositoryInterface
{
    public function findByPath(string $path): ?Media;

    /** Create the row of a file, or update it when the path is already in the library. */
    public function saveForPath(string $path, array $attributes): Media;

    public function deleteByPath(string $path): void;

    /**
     * The file moved (media:move-to-r2): its row gets the new path and $attributes. When the new
     * path already has a row, the old row is removed instead.
     */
    public function movePath(string $from, string $to, array $attributes): void;

    /** @return list<string> every path in the library */
    public function paths(): array;

    /**
     * Images, newest first; with $search, those whose title, alt text or file name match.
     *
     * @return Collection<int, Media>
     */
    public function latestImages(?string $search, int $limit): Collection;

    /** @return list<string> the top-level folders in use (articles, authors, branding, ...) */
    public function topFolders(): array;
}
