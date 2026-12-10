<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One morning brief of the site (BriefService).
 *
 * @property int $id
 * @property \Illuminate\Support\Carbon $day
 * @property array<string, mixed> $facts
 * @property string|null $headline
 * @property list<string>|null $happened
 * @property list<string>|null $worked
 * @property list<string>|null $attention
 * @property list<array{kind: string, count?: int, query?: string, impressions?: int, done?: string}>|null $actions
 * @property string|null $model
 * @property int $tokens
 * @property \Illuminate\Support\Carbon|null $sent_at
 * @property \Illuminate\Support\Carbon $created_at
 */
class Brief extends Model
{
    protected $table = 'newsroom_briefs';

    protected $guarded = ['id'];

    protected $casts = [
        'day' => 'date',
        'facts' => 'array',
        'happened' => 'array',
        'worked' => 'array',
        'attention' => 'array',
        'actions' => 'array',
        'sent_at' => 'datetime',
    ];
}
