<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
| Site routes, shared by every site. The "site" middleware group (bootstrap/app.php)
| starts tenancy from the request's domain. Each module's routes/tenant.php is loaded
| inside the same group (home, articles, categories, beacon, ...).
*/

Route::middleware('site')->group(function () {
    foreach (glob(base_path('Modules/*/routes/tenant.php')) ?: [] as $file) {
        require $file;
    }
});
