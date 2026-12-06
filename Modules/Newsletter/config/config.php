<?php

declare(strict_types=1);

return [
    'name' => 'Newsletter',

    // Sign-ups allowed per visitor IP per minute (spam protection, with the honeypot field).
    'throttle_per_minute' => (int) env('NEWSLETTER_THROTTLE', 5),
];
