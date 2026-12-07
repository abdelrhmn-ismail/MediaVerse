<?php

declare(strict_types=1);

namespace Modules\Core\Media\Contracts;

/**
 * Tells SiteMedia::release() whether a file is still used somewhere in the current site, so a
 * file shared by several items (picked from the media library) is not deleted with the first one.
 *
 * The Media module binds the real check (articles, pages, categories, authors, share images,
 * site settings). Core's fallback, KeepAllMedia, keeps every file.
 */
interface MediaUsageChecker
{
    public function isUsed(string $path): bool;
}
