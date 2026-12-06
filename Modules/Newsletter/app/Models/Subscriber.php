<?php

declare(strict_types=1);

namespace Modules\Newsletter\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\Newsletter\Enums\SubscriberStatus;

/**
 * A newsletter sign-up on the current site (site database).
 *
 * @property int $id
 * @property string $email
 * @property SubscriberStatus $status
 * @property string $token
 * @property string|null $source
 * @property \Illuminate\Support\Carbon|null $subscribed_at
 * @property \Illuminate\Support\Carbon|null $unsubscribed_at
 */
class Subscriber extends Model
{
    protected $table = 'newsletter_subscribers';

    protected $fillable = ['email', 'status', 'token', 'source', 'subscribed_at', 'unsubscribed_at'];

    protected $hidden = ['token'];

    protected function casts(): array
    {
        return [
            'status' => SubscriberStatus::class,
            'subscribed_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
        ];
    }

    public function isSubscribed(): bool
    {
        return $this->status === SubscriberStatus::Subscribed;
    }
}
