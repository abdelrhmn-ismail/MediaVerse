<?php

declare(strict_types=1);

namespace Modules\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Modules\Core\Media\StoredFile;

/**
 * A file was saved by SiteMedia for the current site. The Media module listens to it
 * and adds the file to the site's media library; Core does not know about the library.
 */
final class MediaStored
{
    use Dispatchable;

    public function __construct(
        public readonly StoredFile $file,
        public readonly string $folder,
        public readonly string $name,
    ) {
    }
}
