<?php

use Illuminate\Support\Facades\Route;

/*
| Central routes. They answer only on the central domains (CENTRAL_DOMAINS in .env),
| so they never clash with a site's routes. The central app is the admin panel only;
| Filament registers its own routes under /admin.
*/

foreach (config('tenancy.central_domains') as $i => $domain) {
    Route::domain($domain)->group(function () use ($i) {
        Route::get('/', fn () => redirect('/admin'));

        // Language of the admin panel (user menu › language).
        Route::get('/admin/language/{locale}', \App\Http\Controllers\AdminLanguageController::class)
            ->middleware(['web', 'auth'])
            ->where('locale', '[a-z]{2}(_[A-Z]{2})?')
            // Route names must be unique (route:cache): the first central domain keeps the plain name.
            ->name($i === 0 ? 'admin.language' : 'admin.language.'.$i);
    });
}
