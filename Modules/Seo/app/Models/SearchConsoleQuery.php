<?php

declare(strict_types=1);

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;

/** Google Search Console data of the site (see SearchConsoleService). */
class SearchConsoleQuery extends Model
{
    protected $table = 'search_console_queries';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['clicks' => 'integer', 'impressions' => 'integer', 'position' => 'float'];
}
