<?php

declare(strict_types=1);

namespace Modules\Pages\Providers;

use Illuminate\Support\Facades\View;
use Modules\Pages\View\NavigationComposer;
use Nwidart\Modules\Support\ModuleServiceProvider;

class PagesServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Pages';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'pages';

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Pages\Repositories\Contracts\PageRepositoryInterface::class => \Modules\Pages\Repositories\Eloquent\PageRepository::class,
        \Modules\Pages\Repositories\Contracts\MenuItemRepositoryInterface::class => \Modules\Pages\Repositories\Eloquent\MenuItemRepository::class,
    ];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->scoped(NavigationComposer::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Every theme view gets $headerMenu and $footerMenu.
        View::composer('theme::*', NavigationComposer::class);
    }
}
