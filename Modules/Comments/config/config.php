<?php

declare(strict_types=1);

return [
    'name' => 'Comments',

    // Comments allowed per visitor IP per minute (spam protection, with the honeypot field).
    'throttle_per_minute' => (int) env('COMMENTS_THROTTLE', 5),

    // Longest comment, in characters.
    'max_length' => 5000,
];
