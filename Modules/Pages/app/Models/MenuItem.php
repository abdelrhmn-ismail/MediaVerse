<?php

declare(strict_types=1);

namespace Modules\Pages\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Modules\Pages\Enums\MenuItemType;
use Modules\Pages\Enums\MenuLocation;

/**
 * One link of the header or footer menu. Points to a category or page (target_id) or to a URL.
 *
 * @property int $id
 * @property MenuLocation $location
 * @property int|null $parent_id
 * @property string|null $label
 * @property MenuItemType $type
 * @property int|null $target_id
 * @property string|null $url
 * @property int $position
 * @property bool $open_in_new_tab
 * @property bool $is_active
 */
class MenuItem extends Model
{
    protected $fillable = ['location', 'parent_id', 'label', 'type', 'target_id', 'url', 'position', 'open_in_new_tab', 'is_active'];

    protected $casts = [
        'location' => MenuLocation::class,
        'type' => MenuItemType::class,
        'target_id' => 'integer',
        'position' => 'integer',
        'open_in_new_tab' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }
}
