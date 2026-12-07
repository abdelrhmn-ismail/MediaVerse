<?php

declare(strict_types=1);

namespace Modules\Seo\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One IndexNow ping of the current site (site database).
 *
 * @property int $id
 * @property int $url_count
 * @property string|null $first_url
 * @property int|null $status_code  null when the request failed
 * @property string|null $error
 * @property \Illuminate\Support\Carbon|null $created_at
 */
class IndexNowSubmission extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'indexnow_submissions';

    protected $fillable = ['url_count', 'first_url', 'status_code', 'error'];

    protected function casts(): array
    {
        return [
            'url_count' => 'integer',
            'status_code' => 'integer',
        ];
    }

    /** IndexNow answers 200 (received) or 202 (received, key check pending). */
    public function isSuccessful(): bool
    {
        return in_array($this->status_code, [200, 202], true);
    }
}
