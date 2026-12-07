<?php

declare(strict_types=1);

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;
use Modules\Analytics\Http\Controllers\Front\BeaconController;
use Modules\Analytics\Http\Controllers\Front\EventController;

// Loaded inside the "site" middleware group (routes/tenant.php).
// No CSRF token: sendBeacon cannot send one, and the endpoint only updates
// engagement numbers of a page view the visitor already has the id of.
Route::post('/_mv/beacon', BeaconController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->middleware('throttle:120,1')
    ->name('analytics.beacon');

// Goals reported by the browser (outbound and share clicks), same rules as the beacon.
Route::post('/_mv/event', EventController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->middleware('throttle:60,1')
    ->name('analytics.event');
