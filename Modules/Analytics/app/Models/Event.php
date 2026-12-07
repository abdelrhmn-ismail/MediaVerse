<?php

declare(strict_types=1);

namespace Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Analytics\Enums\EventType;

/**
 * Something a visitor did besides viewing a page: a search or a goal (site database).
 *
 * @property EventType $name
 */
class Event extends Model
{
    protected $table = 'analytics_events';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected $casts = [
        'name' => EventType::class,
        'occurred_at' => 'datetime',
    ];
}
