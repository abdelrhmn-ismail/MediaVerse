<?php

declare(strict_types=1);

namespace Modules\Pages\View;

use Illuminate\View\View;
use Modules\Pages\Services\MenuService;

/**
 * Gives every theme view $headerMenu and $footerMenu (list of MenuLink, ready to print).
 * Scoped: built once per request and site (and cached by MenuService).
 */
class NavigationComposer
{
    /** @var array<string, array{headerMenu: list<\Modules\Pages\Support\MenuLink>, footerMenu: list<\Modules\Pages\Support\MenuLink>}> */
    protected array $menus = [];

    public function __construct(protected MenuService $menu)
    {
    }

    public function compose(View $view): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        $view->with($this->menus[(string) tenant('id')] ??= [
            'headerMenu' => $this->menu->header(),
            'footerMenu' => $this->menu->footer(),
        ]);
    }
}
