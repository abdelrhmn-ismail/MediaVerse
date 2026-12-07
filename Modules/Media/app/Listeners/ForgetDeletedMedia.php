<?php

declare(strict_types=1);

namespace Modules\Media\Listeners;

use Modules\Core\Events\MediaDeleted;
use Modules\Media\Services\MediaLibraryService;

/** A file SiteMedia deleted leaves the site's media library too. */
class ForgetDeletedMedia
{
    public function __construct(
        protected MediaLibraryService $library,
    ) {
    }

    public function handle(MediaDeleted $event): void
    {
        if (tenancy()->initialized) {
            $this->library->forget($event->path);
        }
    }
}
