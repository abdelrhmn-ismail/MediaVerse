<?php

declare(strict_types=1);

namespace Modules\Comments\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Modules\Articles\Models\Article;
use Modules\Comments\Enums\CommentStatus;

/**
 * A reader comment under an article (site database). parent_id is set on replies
 * (one level only: a reply never has replies of its own).
 *
 * @property int $id
 * @property int $article_id
 * @property int|null $parent_id
 * @property string $author_name
 * @property string|null $author_email
 * @property string $body
 * @property CommentStatus $status
 * @property string|null $ip_hash
 * @property string|null $user_agent
 * @property Carbon|null $approved_at
 * @property Carbon $created_at
 * @property-read Article|null $article
 * @property-read Comment|null $parent
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Comment> $replies
 */
class Comment extends Model
{
    protected $fillable = [
        'article_id', 'parent_id', 'author_name', 'author_email', 'body',
        'status', 'ip_hash', 'user_agent', 'approved_at',
    ];

    protected $hidden = ['ip_hash'];

    protected function casts(): array
    {
        return [
            'status' => CommentStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function isApproved(): bool
    {
        return $this->status === CommentStatus::Approved;
    }

    public function isPending(): bool
    {
        return $this->status === CommentStatus::Pending;
    }

    public function isSpam(): bool
    {
        return $this->status === CommentStatus::Spam;
    }

    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    /** First letter of the name, for the avatar circle. */
    public function initial(): string
    {
        return mb_strtoupper(mb_substr(trim($this->author_name), 0, 1)) ?: '?';
    }
}
