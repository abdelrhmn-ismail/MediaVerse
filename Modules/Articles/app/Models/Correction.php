<?php

declare(strict_types=1);

namespace Modules\Articles\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A correction made to an article.
 *
 * @property int $id
 * @property int $article_id
 * @property string $text
 */
class Correction extends Model
{
    protected $table = 'article_corrections';

    protected $fillable = ['article_id', 'text', 'created_by'];

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
