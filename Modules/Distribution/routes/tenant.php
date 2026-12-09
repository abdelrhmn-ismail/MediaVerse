<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Modules\Distribution\Http\Controllers\Front\PushController;

// Loaded inside the "site" middleware group (routes/tenant.php).

// Service worker for breaking news alerts (web push). It must be served from the root.
Route::get('/sw.js', [PushController::class, 'serviceWorker'])->name('distribution.sw');

// Subscribe / unsubscribe calls of the alert button. No CSRF token (pages stay cacheable): the
// controller checks that the Origin header is the site itself, and the calls only add or remove
// a browser's own push address.
Route::post('/_mv/push/subscribe', [PushController::class, 'subscribe'])
    ->withoutMiddleware(PreventRequestForgery::class)
    ->middleware('throttle:'.config('distribution.throttle_per_minute', 10).',1')
    ->name('distribution.push.subscribe');

Route::post('/_mv/push/unsubscribe', [PushController::class, 'unsubscribe'])
    ->withoutMiddleware(PreventRequestForgery::class)
    ->middleware('throttle:'.config('distribution.throttle_per_minute', 10).',1')
    ->name('distribution.push.unsubscribe');
