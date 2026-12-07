<?php

declare(strict_types=1);

namespace Modules\Pages\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Modules\Core\Listeners\FlushContentCache;
use Modules\Pages\Models\Page;

class EventServiceProvider extends ServiceProvider
{
    /**
     * Pages are in the sitemap and in the menus: rebuild the cached copies when one changes.
     * Menu links are flushed by MenuService (they are saved in bulk).
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        'eloquent.saved: '.Page::class => [FlushContentCache::class],
        'eloquent.deleted: '.Page::class => [FlushContentCache::class],
    ];

    /**
     * Keep Laravel's email verification listener from being registered once more for this module.
     */
    protected function configureEmailVerification(): void {}
}
