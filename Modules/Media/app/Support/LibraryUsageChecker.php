<?php

declare(strict_types=1);

namespace Modules\Media\Support;

use Modules\Core\Media\Contracts\MediaUsageChecker;
use Modules\Media\Services\MediaLibraryService;

/**
 * Core's SiteMedia::release() asks here before deleting a file an item no longer uses:
 * the same "where used" check as the media library (articles, pages, categories, authors,
 * share images, site settings).
 */
class LibraryUsageChecker implements MediaUsageChecker
{
    public function __construct(
        protected MediaLibraryService $library,
    ) {
    }

    public function isUsed(string $path): bool
    {
        return $this->library->isUsed($path);
    }
}
