<?php

declare(strict_types=1);

namespace Modules\Media\Listeners;

use Modules\Core\Events\MediaStored;
use Modules\Media\Services\MediaLibraryService;

/** Every file SiteMedia saves for a site becomes an item of that site's media library. */
class RegisterStoredMedia
{
    public function __construct(
        protected MediaLibraryService $library,
    ) {
    }

    public function handle(MediaStored $event): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        $userId = auth()->id();

        $this->library->register($event->file, $event->folder, $event->name, is_numeric($userId) ? (int) $userId : null);
    }
}
