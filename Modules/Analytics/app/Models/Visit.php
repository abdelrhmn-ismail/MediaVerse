<?php

declare(strict_types=1);

namespace Modules\Analytics\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Analytics\Enums\SourceType;

/**
 * A visit (session).
 *
 * @property SourceType $source_type
 */
class Visit extends Model
{
    protected $table = 'analytics_visits';

    protected $guarded = ['id'];

    protected $casts = [
        'started_at' => 'datetime',
        'last_activity_at' => 'datetime',
        'is_bounce' => 'boolean',
        'is_new_visitor' => 'boolean',
        'source_type' => SourceType::class,
    ];

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class);
    }

    public function pageViews(): HasMany
    {
        return $this->hasMany(PageView::class);
    }
}
