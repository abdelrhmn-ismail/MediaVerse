<?php

namespace Modules\Authors\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event handler mappings for the module.
     *
     * Laravel discovers listeners only in the application's own event service provider, not in this one.
     * List the module's listeners here, or add the module's Listeners directory to the application's
     * discovery paths with withEvents(discover: [...]) in bootstrap/app.php.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        // Author names and pages show on cached pages and feeds.
        'eloquent.saved: '.\Modules\Authors\Models\Author::class => [\Modules\Core\Listeners\FlushContentCache::class],
        'eloquent.deleted: '.\Modules\Authors\Models\Author::class => [\Modules\Core\Listeners\FlushContentCache::class],
    ];

    /**
     * Keep Laravel's email verification listener from being registered once more for this module.
     *
     * The application's event service provider already registers it; without this override,
     * each module would send the verification email again.
     */
    protected function configureEmailVerification(): void {}
}
