<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Articles\Models\Article;
use Modules\Newsroom\Enums\SeoFixStatus;

/**
 * One AI fix of an article's SEO problems (SeoFixService).
 *
 * @property int $id
 * @property int $article_id
 * @property SeoFixStatus $status
 * @property list<string> $problems
 * @property array<string, mixed>|null $changes
 * @property list<string>|null $skipped
 * @property string|null $error
 * @property string|null $model
 * @property int $tokens
 * @property int|null $admin_user_id
 * @property \Illuminate\Support\Carbon|null $applied_at
 * @property \Illuminate\Support\Carbon $created_at
 * @property-read Article|null $article
 */
class SeoFix extends Model
{
    protected $table = 'newsroom_seo_fixes';

    protected $guarded = ['id'];

    protected $casts = [
        'status' => SeoFixStatus::class,
        'problems' => 'array',
        'changes' => 'array',
        'skipped' => 'array',
        'applied_at' => 'datetime',
    ];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
