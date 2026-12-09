<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Admins\Services\AdminUserService;

/**
 * The language switch in the admin's user menu: saves the language on the admin and goes back.
 */
class AdminLanguageController
{
    public function __invoke(Request $request, string $locale, AdminUserService $admins): RedirectResponse
    {
        $admins->setLocale($request->user(), $locale);

        return redirect()->back(fallback: '/admin');
    }
}
