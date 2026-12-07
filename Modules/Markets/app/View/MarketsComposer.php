<?php

declare(strict_types=1);

namespace Modules\Markets\View;

use Illuminate\View\View;
use Modules\Markets\Services\MarketService;

/**
 * Gives every theme view $markets: MarketService::forSite() (null when the site has markets off).
 * Scoped: built once per request and site.
 */
class MarketsComposer
{
    /** @var array<string, array<string, mixed>|null> */
    protected array $markets = [];

    public function __construct(protected MarketService $service)
    {
    }

    public function compose(View $view): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        $site = (string) tenant('id');

        if (! array_key_exists($site, $this->markets)) {
            $this->markets[$site] = $this->service->forSite();
        }

        $view->with('markets', $this->markets[$site]);
    }
}
