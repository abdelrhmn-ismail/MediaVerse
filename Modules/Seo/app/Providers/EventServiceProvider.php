<?php

namespace Modules\Seo\Providers;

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
        // Sitemaps and feeds are rebuilt when published content changes.
        'eloquent.saved: '.\Modules\Articles\Models\Article::class => [\Modules\Seo\Listeners\FlushFeeds::class],
        'eloquent.deleted: '.\Modules\Articles\Models\Article::class => [\Modules\Seo\Listeners\FlushFeeds::class],
        'eloquent.saved: '.\Modules\Articles\Models\Category::class => [\Modules\Seo\Listeners\FlushFeeds::class],
        'eloquent.deleted: '.\Modules\Articles\Models\Category::class => [\Modules\Seo\Listeners\FlushFeeds::class],
        'eloquent.saved: '.\Modules\Authors\Models\Author::class => [\Modules\Seo\Listeners\FlushFeeds::class],
        'eloquent.deleted: '.\Modules\Authors\Models\Author::class => [\Modules\Seo\Listeners\FlushFeeds::class],
        // "Leave out of sitemaps" / noindex live in the SEO data.
        'eloquent.saved: '.\Modules\Seo\Models\SeoMeta::class => [\Modules\Seo\Listeners\FlushFeeds::class],
    ];

    /**
     * Keep Laravel's email verification listener from being registered once more for this module.
     *
     * The application's event service provider already registers it; without this override,
     * each module would send the verification email again.
     */
    protected function configureEmailVerification(): void {}
}
