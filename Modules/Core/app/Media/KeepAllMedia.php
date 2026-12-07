<?php

declare(strict_types=1);

namespace Modules\Core\Media;

use Modules\Core\Media\Contracts\MediaUsageChecker;

/**
 * Fallback when no module can say where files are used: every file counts as used, so
 * SiteMedia::release() never deletes a file it cannot check.
 */
class KeepAllMedia implements MediaUsageChecker
{
    public function isUsed(string $path): bool
    {
        return true;
    }
}
