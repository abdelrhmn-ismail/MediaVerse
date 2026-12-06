<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
| Site routes, shared by every site. Tenancy is started from the request's domain.
| Module front-end routes (articles, categories, ...) use the same middleware group.
|
| Temporary placeholder until the theme system is built (phase 5).
*/

Route::middleware([
    'web',
    InitializeTenancyByDomain::class,
    PreventAccessFromCentralDomains::class,
])->group(function () {
    Route::get('/', function () {
        return response()->json([
            'site' => tenant('id'),
            'name' => tenant('name'),
            'theme' => tenant('theme'),
            'database' => DB::connection()->getDatabaseName(),
        ]);
    });
});
