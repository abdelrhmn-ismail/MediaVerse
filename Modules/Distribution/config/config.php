<?php

declare(strict_types=1);

return [
    'name' => 'Distribution',

    /*
    | Only articles that went live less than this many hours ago are posted (an old article
    | published again, or imported, is not sent to the channels).
    */
    'max_age_hours' => 12,

    // Bluesky server (AT Protocol). Each site signs in with its own handle and app password.
    'bluesky' => [
        'service' => 'https://bsky.social',
    ],

    // Facebook Graph API version used for page posts.
    'facebook' => [
        'graph' => 'https://graph.facebook.com/v21.0',
    ],

    /*
    | Web push (VAPID). The keys are made once for the whole platform in Integrations › Channels ›
    | Web push and copied here on every request; never in .env.
    */
    'push' => [
        'public_key' => null,
        'private_key' => null,
        'subject' => null,
        // Notifications are kept by the push service this long when the browser is offline.
        'ttl' => 3600,
    ],

    // Subscribe / unsubscribe calls allowed per visitor IP per minute.
    'throttle_per_minute' => 10,
];
