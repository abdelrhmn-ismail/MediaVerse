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
        // "Leave out of sitemaps" / noindex live in the SEO data: rebuild the sitemaps.
        'eloquent.saved: '.\Modules\Seo\Models\SeoMeta::class => [\Modules\Core\Listeners\FlushContentCache::class],
        // Topic pages (and the cached pages that show them).
        'eloquent.saved: '.\Modules\Seo\Models\Topic::class => [\Modules\Core\Listeners\FlushContentCache::class],
        'eloquent.deleted: '.\Modules\Seo\Models\Topic::class => [\Modules\Core\Listeners\FlushContentCache::class],
        // Internal links: recorded on every save; related articles link to a new one when it goes live.
        'eloquent.saved: '.\Modules\Articles\Models\Article::class => [\Modules\Seo\Listeners\LinkArticle::class],
        'eloquent.forceDeleted: '.\Modules\Articles\Models\Article::class => [\Modules\Seo\Listeners\ForgetArticleLinks::class],
    ];

    /**
     * Keep Laravel's email verification listener from being registered once more for this module.
     *
     * The application's event service provider already registers it; without this override,
     * each module would send the verification email again.
     */
    protected function configureEmailVerification(): void {}
}
