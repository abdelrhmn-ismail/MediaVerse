<?php

declare(strict_types=1);

namespace Modules\Newsroom\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

class NewsroomServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Newsroom';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'newsroom';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Newsroom\Repositories\Contracts\AiUsageRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\AiUsageRepository::class,
        \Modules\Newsroom\Repositories\Contracts\RunRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\RunRepository::class,
        \Modules\Newsroom\Repositories\Contracts\StoryRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\StoryRepository::class,
        \Modules\Newsroom\Repositories\Contracts\SourceRepositoryInterface::class => \Modules\Newsroom\Repositories\Eloquent\SourceRepository::class,
    ];
}
