<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Newsletter\Http\Controllers\Front\NewsletterController;

// Loaded inside the "site" middleware group (routes/tenant.php).

Route::get('/newsletter', [NewsletterController::class, 'show'])->name('newsletter.show');

Route::post('/newsletter', [NewsletterController::class, 'subscribe'])
    ->middleware('throttle:'.config('newsletter.throttle_per_minute', 5).',1')
    ->name('newsletter.subscribe');

Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'confirmUnsubscribe'])
    ->where('token', '[A-Za-z0-9]{48}')
    ->name('newsletter.unsubscribe');

Route::post('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])
    ->where('token', '[A-Za-z0-9]{48}')
    ->name('newsletter.unsubscribe.confirm');
