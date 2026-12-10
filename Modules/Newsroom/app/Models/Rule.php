<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Articles\Models\Category;
use Modules\Newsroom\Enums\RuleAction;
use Modules\Newsroom\Enums\RuleTrigger;

/**
 * A rule of the site (RuleService).
 *
 * @property int $id
 * @property string $name
 * @property bool $is_active
 * @property RuleTrigger $trigger
 * @property int $threshold
 * @property int|null $category_id
 * @property RuleAction $action
 * @property string|null $message
 * @property int $cooldown_hours
 * @property \Illuminate\Support\Carbon|null $last_fired_at
 * @property int $fired_count
 * @property \Illuminate\Support\Carbon $created_at
 */
class Rule extends Model
{
    protected $table = 'newsroom_rules';

    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'trigger' => RuleTrigger::class,
        'action' => RuleAction::class,
        'threshold' => 'integer',
        'cooldown_hours' => 'integer',
        'last_fired_at' => 'datetime',
        'fired_count' => 'integer',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(RuleRun::class);
    }
}
