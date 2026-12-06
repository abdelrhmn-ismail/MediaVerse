<?php

declare(strict_types=1);

return [
    'name' => 'Markets',

    // Where prices come from: "demo" (made-up prices, marked "Demo prices" on the site) or "twelvedata".
    // Showing real prices to the public needs a provider plan licensed for display (see docs/DEPLOYMENT.md).
    'provider' => env('MARKETS_PROVIDER', 'demo'),

    // How often the scheduler refreshes prices on every site that has markets turned on.
    'refresh_minutes' => (int) env('MARKETS_REFRESH_MINUTES', 15),

    'twelvedata' => [
        'key' => env('TWELVEDATA_API_KEY'),
        'url' => env('TWELVEDATA_URL', 'https://api.twelvedata.com'),
    ],
];
