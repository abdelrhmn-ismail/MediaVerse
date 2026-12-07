<?php

declare(strict_types=1);

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Seo\Enums\RedirectType;

/**
 * A redirect of the current site (site database): an old path sent to a new URL (301/302),
 * or a removed path answered with 410 Gone.
 *
 * @property int $id
 * @property string $from_path
 * @property string|null $to_path  a path on the site ("/new") or a full URL; null for 410
 * @property RedirectType $status_code
 * @property int $hits
 * @property \Illuminate\Support\Carbon|null $last_hit_at
 * @property bool $is_automatic
 */
class Redirect extends Model
{
    protected $table = 'redirects';

    protected $fillable = ['from_path', 'to_path', 'status_code', 'hits', 'last_hit_at', 'is_automatic'];

    protected function casts(): array
    {
        return [
            'status_code' => RedirectType::class,
            'hits' => 'integer',
            'last_hit_at' => 'datetime',
            'is_automatic' => 'boolean',
        ];
    }

    public function isGone(): bool
    {
        return $this->status_code === RedirectType::Gone;
    }
}
