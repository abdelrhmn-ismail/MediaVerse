<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Articles\Models\Article;
use Modules\Newsroom\Enums\RefreshStatus;

/**
 * A refresh of an old live article (RefreshService).
 *
 * @property int $id
 * @property int $article_id
 * @property RefreshStatus $status
 * @property list<array{kind: string, detail: string}> $reasons
 * @property string|null $title
 * @property string|null $excerpt
 * @property string|null $body
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $focus_keyword
 * @property string|null $summary
 * @property list<string>|null $changes
 * @property list<array{url: string, title: string, site: string}>|null $sources
 * @property list<string>|null $problems
 * @property string|null $error
 * @property int $tokens
 * @property \Illuminate\Support\Carbon|null $applied_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read Article|null $article
 */
class Refresh extends Model
{
    protected $table = 'newsroom_refreshes';

    protected $guarded = ['id'];

    protected $casts = [
        'status' => RefreshStatus::class,
        'reasons' => 'array',
        'changes' => 'array',
        'sources' => 'array',
        'problems' => 'array',
        'tokens' => 'integer',
        'applied_at' => 'datetime',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
