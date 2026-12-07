<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Markets\Http\Controllers\Front\MarketsController;

// Loaded inside the "site" middleware group (routes/tenant.php).

Route::get('/markets', MarketsController::class)->name('markets.show');
