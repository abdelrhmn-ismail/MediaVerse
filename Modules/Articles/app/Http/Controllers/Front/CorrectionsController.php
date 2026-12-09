<?php

declare(strict_types=1);

namespace Modules\Articles\Http\Controllers\Front;

use Illuminate\Contracts\View\View;
use Modules\Analytics\Services\TrackingContext;
use Modules\Articles\Services\CorrectionService;
use Modules\Seo\Services\PageMetaService;

class CorrectionsController
{
    public function __invoke(CorrectionService $corrections, PageMetaService $meta, TrackingContext $tracking): View
    {
        $tracking->set('page', null, 'Corrections');

        return view('theme::pages.corrections', [
            'corrections' => $corrections->forPublicPage(),
            'meta' => $meta->page('Corrections', 'Every correction made to an article on '.tenant('name').', newest first.', '/corrections'),
        ]);
    }
}
