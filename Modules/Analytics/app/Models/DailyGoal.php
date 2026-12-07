<?php

declare(strict_types=1);

namespace Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Goals reached on one day, per dimension (site database).
 */
class DailyGoal extends Model
{
    protected $table = 'analytics_daily_goals';

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];
}
