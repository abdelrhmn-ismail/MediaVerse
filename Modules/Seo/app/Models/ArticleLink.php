<?php

declare(strict_types=1);

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One internal link: article from_article_id links to article to_article_id.
 *
 * @property int $from_article_id
 * @property int $to_article_id
 */
class ArticleLink extends Model
{
    protected $table = 'article_links';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = null;

    protected $fillable = ['from_article_id', 'to_article_id'];
}
