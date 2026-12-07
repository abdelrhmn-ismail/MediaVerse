<?php

declare(strict_types=1);

namespace Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Internal search terms of one day (site database).
 */
class DailySearch extends Model
{
    protected $table = 'analytics_daily_searches';

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];
}
