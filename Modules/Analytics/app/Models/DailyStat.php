<?php

declare(strict_types=1);

namespace Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pre-computed numbers for one day + dimension + value (site database).
 */
class DailyStat extends Model
{
    protected $table = 'analytics_daily_stats';

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];
}
