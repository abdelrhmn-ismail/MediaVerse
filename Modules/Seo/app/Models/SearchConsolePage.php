<?php

declare(strict_types=1);

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;

/** Google Search Console data of the site (see SearchConsoleService). */
class SearchConsolePage extends Model
{
    protected $table = 'search_console_pages';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['date' => 'date', 'clicks' => 'integer', 'impressions' => 'integer', 'position' => 'float'];
}
