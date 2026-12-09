<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Newsroom\Enums\EventKind;

/**
 * One event on the site's calendar.
 *
 * @property int $id
 * @property string $title
 * @property EventKind $kind
 * @property \Illuminate\Support\Carbon $starts_at
 * @property string|null $details
 * @property list<string>|null $keywords
 * @property bool $write_preview
 * @property bool $write_result
 * @property string $source
 * @property string|null $external_id
 * @property int|null $preview_story_id
 * @property int|null $result_story_id
 */
class Event extends Model
{
    protected $table = 'newsroom_events';

    protected $guarded = ['id'];

    protected $casts = [
        'kind' => EventKind::class,
        'starts_at' => 'datetime',
        'keywords' => 'array',
        'write_preview' => 'boolean',
        'write_result' => 'boolean',
    ];

    public function previewStory(): BelongsTo
    {
        return $this->belongsTo(Story::class, 'preview_story_id');
    }

    public function resultStory(): BelongsTo
    {
        return $this->belongsTo(Story::class, 'result_story_id');
    }
}
