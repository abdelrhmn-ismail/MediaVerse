<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One time a rule fired, for one article or category.
 *
 * @property int $id
 * @property int $rule_id
 * @property string $target_type
 * @property int $target_id
 * @property string|null $target_name
 * @property bool $ok
 * @property string $result
 * @property \Illuminate\Support\Carbon $created_at
 */
class RuleRun extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'newsroom_rule_runs';

    protected $guarded = ['id'];

    protected $casts = [
        'ok' => 'boolean',
        'created_at' => 'datetime',
    ];
}
