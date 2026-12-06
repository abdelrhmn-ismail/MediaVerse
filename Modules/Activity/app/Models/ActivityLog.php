<?php

declare(strict_types=1);

namespace Modules\Activity\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Modules\Activity\Enums\ActivityAction;

/**
 * One admin change on the site (site database).
 *
 * @property ActivityAction $action
 * @property array<string, array{old: mixed, new: mixed}>|null $changes
 */
class ActivityLog extends Model
{
    protected $table = 'activity_log';

    public const UPDATED_AT = null;

    protected $fillable = ['admin_user_id', 'admin_name', 'action', 'subject_type', 'subject_id', 'subject_label', 'changes', 'created_at'];

    protected $casts = [
        'action' => ActivityAction::class,
        'changes' => 'array',
        'created_at' => 'datetime',
    ];

    /** "Article", "Site setting", ... */
    public function subjectName(): string
    {
        return Str::headline(class_basename($this->subject_type));
    }
}
