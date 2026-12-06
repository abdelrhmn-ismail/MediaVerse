<?php

declare(strict_types=1);

namespace Modules\Sites\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A group of site settings, stored in the site's own database.
 *
 * @property string $group
 * @property array|null $value
 */
class SiteSetting extends Model
{
    protected $fillable = ['group', 'value'];

    protected $casts = [
        'value' => 'array',
    ];
}
