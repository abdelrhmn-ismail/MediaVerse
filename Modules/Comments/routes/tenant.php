<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Comments\Http\Controllers\Front\CommentController;

// Loaded inside the "site" middleware group (routes/tenant.php).

Route::post('/comments', [CommentController::class, 'store'])
    ->middleware('throttle:'.config('comments.throttle_per_minute', 5).',1')
    ->name('comments.store');
