<?php

declare(strict_types=1);

return [
    'name' => 'Activity',

    // Models whose admin changes are logged (in each site's own database).
    'models' => [
        \Modules\Articles\Models\Article::class,
        \Modules\Articles\Models\Category::class,
        \Modules\Articles\Models\Tag::class,
        \Modules\Authors\Models\Author::class,
        \Modules\Sites\Models\SiteSetting::class,
    ],

    // Attributes never stored in the change log (large or noisy).
    'ignored_attributes' => ['body', 'created_at', 'updated_at', 'deleted_at', 'word_count', 'reading_time', 'views_count', 'created_by', 'updated_by'],

    // Activity entries older than this are deleted by activity:prune.
    'retention_days' => (int) env('ACTIVITY_RETENTION_DAYS', 365),
];
