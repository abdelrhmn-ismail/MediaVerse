<?php

declare(strict_types=1);

namespace Modules\Newsroom\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * AI use of one provider model on one day, and its rest period. Central database.
 */
class AiUsage extends Model
{
    use CentralConnection;

    protected $table = 'newsroom_ai_usage';

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
        'cooldown_until' => 'datetime',
        'provider_limits' => 'array',
        'limits_checked_at' => 'datetime',
    ];

    public function isResting(): bool
    {
        return $this->cooldown_until !== null && $this->cooldown_until->isFuture();
    }
}
