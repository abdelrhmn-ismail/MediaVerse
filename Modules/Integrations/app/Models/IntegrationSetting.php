<?php

declare(strict_types=1);

namespace Modules\Integrations\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * The saved values of one outside service (see Modules\Integrations\Support\Integration).
 * Central database; "values" is encrypted with APP_KEY.
 */
class IntegrationSetting extends Model
{
    use CentralConnection;

    protected $guarded = ['id'];

    protected $hidden = ['values'];

    protected $casts = [
        'values' => 'encrypted:array',
        'last_tested_at' => 'datetime',
        'last_test_ok' => 'boolean',
    ];
}
