<?php

declare(strict_types=1);

namespace Modules\Distribution\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Articles\Models\Article;
use Modules\Distribution\Enums\Channel;
use Modules\Distribution\Enums\PostStatus;

/**
 * One article on one channel (site database).
 *
 * @property int $id
 * @property int $article_id
 * @property Channel $channel
 * @property PostStatus $status
 * @property string|null $external_id
 * @property string|null $external_url
 * @property int|null $recipients
 * @property string|null $error
 * @property int $attempts
 * @property \Illuminate\Support\Carbon|null $posted_at
 * @property-read Article|null $article
 */
class DistributionPost extends Model
{
    protected $fillable = ['article_id', 'channel', 'status', 'external_id', 'external_url', 'recipients', 'error', 'attempts', 'posted_at'];

    protected function casts(): array
    {
        return [
            'channel' => Channel::class,
            'status' => PostStatus::class,
            'recipients' => 'integer',
            'attempts' => 'integer',
            'posted_at' => 'datetime',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class)->withTrashed();
    }
}
