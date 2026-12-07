<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;

/** One AI call made for a site. */
class Run extends Model
{
    protected $table = 'newsroom_runs';

    protected $guarded = ['id'];
}
