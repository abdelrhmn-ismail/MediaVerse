<?php

declare(strict_types=1);

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * SEO data of one content item, in the site's database.
 */
class SeoMeta extends Model
{
    protected $table = 'seo_meta';

    protected $guarded = ['id', 'seoable_type', 'seoable_id'];

    protected $casts = [
        'secondary_keywords' => 'array',
        'news_keywords' => 'array',
        'schema_custom' => 'array',
        'robots_index' => 'boolean',
        'robots_follow' => 'boolean',
        'robots_noarchive' => 'boolean',
        'robots_nosnippet' => 'boolean',
        'robots_noimageindex' => 'boolean',
        'sitemap_exclude' => 'boolean',
        'sitemap_priority' => 'float',
        'seo_score' => 'integer',
        'seo_issues' => 'array',
    ];

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }
}
