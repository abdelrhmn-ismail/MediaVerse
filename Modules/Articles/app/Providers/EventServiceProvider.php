<?php

namespace Modules\Articles\Providers;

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
        \Modules\Analytics\Events\PageViewRecorded::class => [
            \Modules\Articles\Listeners\CountArticleView::class,
        ],

        // The site's cached home page, menu, sitemaps and feeds are rebuilt when content changes.
        'eloquent.saved: '.\Modules\Articles\Models\Article::class => [\Modules\Core\Listeners\FlushContentCache::class],
        'eloquent.deleted: '.\Modules\Articles\Models\Article::class => [\Modules\Core\Listeners\FlushContentCache::class],
        'eloquent.saved: '.\Modules\Articles\Models\Category::class => [\Modules\Core\Listeners\FlushContentCache::class],
        'eloquent.deleted: '.\Modules\Articles\Models\Category::class => [\Modules\Core\Listeners\FlushContentCache::class],
        'eloquent.saved: '.\Modules\Articles\Models\Tag::class => [\Modules\Core\Listeners\FlushContentCache::class],
        'eloquent.deleted: '.\Modules\Articles\Models\Tag::class => [\Modules\Core\Listeners\FlushContentCache::class],
    ];

    /**
     * Keep Laravel's email verification listener from being registered once more for this module.
     *
     * The application's event service provider already registers it; without this override,
     * each module would send the verification email again.
     */
    protected function configureEmailVerification(): void {}
}
