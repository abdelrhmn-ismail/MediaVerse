<?php

declare(strict_types=1);

namespace Modules\Media\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Core's SiteMedia announces every saved and deleted file; the library follows.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        \Modules\Core\Events\MediaStored::class => [\Modules\Media\Listeners\RegisterStoredMedia::class],
        \Modules\Core\Events\MediaDeleted::class => [\Modules\Media\Listeners\ForgetDeletedMedia::class],
    ];

    /**
     * Keep Laravel's email verification listener from being registered once more for this module.
     */
    protected function configureEmailVerification(): void {}
}
