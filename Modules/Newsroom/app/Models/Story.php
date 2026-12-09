<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Newsroom\Enums\ArticleType;
use Modules\Newsroom\Enums\StoryStatus;

class Story extends Model
{
    protected $table = 'newsroom_stories';

    protected $guarded = ['id'];

    protected $casts = [
        'status' => StoryStatus::class,
        'type' => ArticleType::class,
        'keywords' => 'array',
        'notes' => 'array',
        'sources' => 'array',
        'signals' => 'array',
        'plan_date' => 'date',
        'publish_at' => 'datetime',
        'found_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'rising_at' => 'datetime',
        'review_reasons' => 'array',
        'reviewed_at' => 'datetime',
        'source_published_at' => 'datetime',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
