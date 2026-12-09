<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Articles\Http\Controllers\Front\AuthorController;
use Modules\Articles\Http\Controllers\Front\CorrectionsController;
use Modules\Articles\Http\Controllers\Front\HomeController;
use Modules\Articles\Http\Controllers\Front\PathController;
use Modules\Articles\Http\Controllers\Front\SearchController;
use Modules\Articles\Http\Controllers\Front\TagController;

// Loaded inside the "site" middleware group (routes/tenant.php).

Route::get('/', HomeController::class)->name('site.home');
Route::get('/search', SearchController::class)->name('site.search');
Route::get('/tag/{slug}', TagController::class)->name('site.tag');
Route::get('/author/{slug}', AuthorController::class)->name('site.author');
Route::get('/corrections', CorrectionsController::class)->name('site.corrections');

// Categories and articles. Registered as the fallback so other modules' routes always win.
Route::get('/{path}', PathController::class)
    ->where('path', '[a-z0-9\-]+(/[a-z0-9\-]+){0,2}')
    ->fallback()
    ->name('site.path');
