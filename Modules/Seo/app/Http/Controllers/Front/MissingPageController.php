<?php

declare(strict_types=1);

namespace Modules\Seo\Http\Controllers\Front;

/**
 * Catch-all for paths no other site route matches (e.g. /2019/05/old-post.html), so they run
 * inside the site's tenancy: they get the theme's 404 page, redirects and the 404 monitor.
 */
class MissingPageController
{
    public function __invoke(): never
    {
        abort(404);
    }
}
