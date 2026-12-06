<?php

declare(strict_types=1);

namespace Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Model;

class BotHit extends Model
{
    public $timestamps = false;

    protected $table = 'analytics_bot_hits';

    protected $guarded = ['id'];

    protected $casts = [
        'hit_at' => 'datetime',
    ];
}
