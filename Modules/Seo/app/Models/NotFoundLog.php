<?php

declare(strict_types=1);

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A missing URL of the current site (site database), counted every time it is requested.
 *
 * @property int $id
 * @property string $path
 * @property int $hits
 * @property string|null $referrer  of the last hit
 * @property \Illuminate\Support\Carbon|null $last_hit_at
 * @property \Illuminate\Support\Carbon|null $created_at  first seen
 */
class NotFoundLog extends Model
{
    protected $table = 'not_found_logs';

    protected $fillable = ['path', 'hits', 'referrer', 'last_hit_at'];

    protected function casts(): array
    {
        return [
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
        ];
    }
}
