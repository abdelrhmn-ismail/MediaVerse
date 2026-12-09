<?php

declare(strict_types=1);

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;

/** Google Search Console data of the site (see SearchConsoleService). */
class SearchConsoleInspection extends Model
{
    protected $table = 'search_console_inspections';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = ['last_crawl_at' => 'datetime', 'checked_at' => 'datetime'];
}
