<?php

declare(strict_types=1);

namespace Modules\Articles\View;

use Illuminate\Support\Collection;
use Illuminate\View\View;
use Modules\Articles\Services\PublicContentService;

/**
 * Gives every theme view $menu (main categories with children). Scoped: loaded once per request and site.
 */
class MenuComposer
{
    /** @var array<string, Collection> */
    protected array $menus = [];

    public function __construct(protected PublicContentService $content)
    {
    }

    public function compose(View $view): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        $view->with('menu', $this->menus[(string) tenant('id')] ??= $this->content->menu());
    }
}
