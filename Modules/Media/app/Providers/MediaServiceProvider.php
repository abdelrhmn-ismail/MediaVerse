<?php

declare(strict_types=1);

namespace Modules\Media\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;

class MediaServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Media';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'media';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    protected array $commands = [
        \Modules\Media\Console\SyncMediaCommand::class,
        \Modules\Media\Console\MoveMediaToR2Command::class,
        \Modules\Media\Console\MakeImageSizesCommand::class,
    ];

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Media\Repositories\Contracts\MediaRepositoryInterface::class => \Modules\Media\Repositories\Eloquent\MediaRepository::class,
        \Modules\Media\Repositories\Contracts\MediaUsageRepositoryInterface::class => \Modules\Media\Repositories\Eloquent\MediaUsageRepository::class,
        \Modules\Media\Repositories\Contracts\MediaReferenceRepositoryInterface::class => \Modules\Media\Repositories\Eloquent\MediaReferenceRepository::class,
        // SiteMedia::release() deletes a replaced or removed file only when nothing else uses it.
        \Modules\Core\Media\Contracts\MediaUsageChecker::class => \Modules\Media\Support\LibraryUsageChecker::class,
    ];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
    ];
}
