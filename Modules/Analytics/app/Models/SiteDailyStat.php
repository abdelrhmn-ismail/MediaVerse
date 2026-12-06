<?php

declare(strict_types=1);

namespace Modules\Analytics\Models;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Daily totals of one site, in the central database (always, even while a site's tenancy is active).
 */
class SiteDailyStat extends Model
{
    use CentralConnection;

    protected $guarded = ['id'];

    protected $casts = [
        'date' => 'date',
    ];

    public function site(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
