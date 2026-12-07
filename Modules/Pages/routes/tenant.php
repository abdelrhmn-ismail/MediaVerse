<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Pages\Http\Controllers\Front\PageController;

// Loaded inside the "site" middleware group (routes/tenant.php).

// Static pages: "/about". Reserved paths (search, feed, newsletter, admin, ...) are skipped, so the
// routes of modules loaded after this one still match; unknown slugs go on to categories (PageController).
$reserved = implode('|', array_map(fn (string $slug): string => preg_quote($slug, '#'), (array) config('pages.reserved_slugs', [])));

Route::get('/{slug}', PageController::class)
    ->where('slug', ($reserved !== '' ? "(?!(?:{$reserved})$)" : '').'[a-z0-9\-]+')
    ->name('pages.show');
