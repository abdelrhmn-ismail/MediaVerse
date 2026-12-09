<?php

declare(strict_types=1);

namespace Modules\Distribution\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        // A new live article is posted to the site's channels (queued, once per channel).
        'eloquent.saved: '.\Modules\Articles\Models\Article::class => [\Modules\Distribution\Listeners\QueueDistribution::class],
    ];

    /**
     * Keep Laravel's email verification listener from being registered once more for this module.
     */
    protected function configureEmailVerification(): void {}
}
