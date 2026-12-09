<?php

declare(strict_types=1);

namespace Modules\Distribution\View;

use Illuminate\View\View;
use Modules\Distribution\Services\PushService;

/**
 * Gives every theme view $pushKey: the public VAPID key when the site sends breaking news alerts,
 * else null (the alert button is left out). Read once per request and site.
 */
class PushComposer
{
    /** @var array<string, string|null> */
    protected array $keys = [];

    public function __construct(protected PushService $push)
    {
    }

    public function compose(View $view): void
    {
        if (! tenancy()->initialized) {
            return;
        }

        $siteId = (string) tenant('id');

        if (! array_key_exists($siteId, $this->keys)) {
            $this->keys[$siteId] = $this->push->publicKey();
        }

        $view->with('pushKey', $this->keys[$siteId]);
    }
}
