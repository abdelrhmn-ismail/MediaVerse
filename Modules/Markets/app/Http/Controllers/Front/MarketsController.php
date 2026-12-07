<?php

declare(strict_types=1);

namespace Modules\Markets\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Modules\Analytics\Services\TrackingContext;
use Modules\Markets\Services\MarketService;
use Modules\Seo\Services\PageMetaService;

/**
 * The /markets page: every active instrument by group. 404 when the site has markets
 * or the markets page turned off. The prices themselves come from $markets (MarketsComposer).
 */
class MarketsController
{
    public function __invoke(MarketService $markets, PageMetaService $meta, TrackingContext $tracking): View
    {
        abort_unless($markets->pageEnabled(), 404);

        $tracking->set('markets', null, 'Markets');

        return view('theme::pages.markets', [
            'meta' => $meta->markets(),
        ]);
    }
}
