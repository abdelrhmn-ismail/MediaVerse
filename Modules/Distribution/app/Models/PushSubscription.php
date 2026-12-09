<?php

declare(strict_types=1);

namespace Modules\Distribution\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A browser that asked for breaking news alerts on this site (site database).
 *
 * @property int $id
 * @property string $endpoint
 * @property string $endpoint_hash
 * @property string $public_key
 * @property string $auth_token
 * @property string $content_encoding
 * @property \Illuminate\Support\Carbon|null $last_sent_at
 */
class PushSubscription extends Model
{
    protected $fillable = ['endpoint', 'endpoint_hash', 'public_key', 'auth_token', 'content_encoding', 'last_sent_at'];

    protected $hidden = ['auth_token'];

    protected function casts(): array
    {
        return [
            'last_sent_at' => 'datetime',
        ];
    }
}
