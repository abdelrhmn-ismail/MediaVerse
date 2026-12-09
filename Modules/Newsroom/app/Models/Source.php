<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Newsroom\Enums\SourceType;

class Source extends Model
{
    protected $table = 'newsroom_sources';

    protected $guarded = ['id'];

    protected $casts = [
        'type' => SourceType::class,
        'is_active' => 'boolean',
        'last_fetched_at' => 'datetime',
    ];
}
