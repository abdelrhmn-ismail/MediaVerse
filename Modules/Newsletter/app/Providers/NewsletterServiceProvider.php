<?php

declare(strict_types=1);

namespace Modules\Newsletter\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

class NewsletterServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Newsletter';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'newsletter';

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Newsletter\Repositories\Contracts\SubscriberRepositoryInterface::class => \Modules\Newsletter\Repositories\Eloquent\SubscriberRepository::class,
    ];
}
