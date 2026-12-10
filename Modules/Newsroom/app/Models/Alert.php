<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Newsroom\Enums\AlertKind;

/**
 * One smart alert of the site (AlertService).
 *
 * @property int $id
 * @property AlertKind $kind
 * @property string $subject
 * @property string $title
 * @property array<string, mixed>|null $facts
 * @property string|null $reason
 * @property string|null $url
 * @property string|null $model
 * @property \Illuminate\Support\Carbon|null $sent_at
 * @property \Illuminate\Support\Carbon|null $seen_at
 * @property \Illuminate\Support\Carbon $created_at
 */
class Alert extends Model
{
    protected $table = 'newsroom_alerts';

    protected $guarded = ['id'];

    protected $casts = [
        'kind' => AlertKind::class,
        'facts' => 'array',
        'sent_at' => 'datetime',
        'seen_at' => 'datetime',
    ];
}
