<?php

declare(strict_types=1);

namespace Modules\Comments\Providers;

use Illuminate\Support\Facades\View;
use Modules\Comments\View\CommentsComposer;
use Nwidart\Modules\Support\ModuleServiceProvider;

class CommentsServiceProvider extends ModuleServiceProvider
{
    /**
     * The name of the module.
     */
    protected string $name = 'Comments';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'comments';

    /**
     * Repository bindings: interface => implementation.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        \Modules\Comments\Repositories\Contracts\CommentRepositoryInterface::class => \Modules\Comments\Repositories\Eloquent\CommentRepository::class,
    ];

    public function boot(): void
    {
        parent::boot();

        // Every theme's article page gets $comments (approved comments and the form settings).
        View::composer('theme::pages.article', CommentsComposer::class);

        // A comment approved, edited or removed: cached article pages are built again (page cache).
        \Illuminate\Support\Facades\Event::listen('eloquent.saved: '.\Modules\Comments\Models\Comment::class, \Modules\Core\Listeners\FlushContentCache::class);
        \Illuminate\Support\Facades\Event::listen('eloquent.deleted: '.\Modules\Comments\Models\Comment::class, \Modules\Core\Listeners\FlushContentCache::class);
    }
}
