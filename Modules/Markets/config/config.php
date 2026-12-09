<?php

declare(strict_types=1);

// Defaults only: the provider, key and refresh time are set in the platform admin
// (Integrations › Market data). Nothing here is read from .env.
return [
    'name' => 'Markets',

    // Where prices come from: "demo" (made-up prices, marked "Demo prices" on the site) or "twelvedata".
    // Showing real prices to the public needs a provider plan licensed for display (see docs/DEPLOYMENT.md).
    'provider' => 'demo',

    // How often the scheduler refreshes prices on every site that has markets turned on.
    'refresh_minutes' => 15,

    'twelvedata' => [
        'key' => null,
        'url' => 'https://api.twelvedata.com',
    ],
];
