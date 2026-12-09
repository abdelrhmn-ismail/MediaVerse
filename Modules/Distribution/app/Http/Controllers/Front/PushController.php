<?php

declare(strict_types=1);

namespace Modules\Distribution\Http\Controllers\Front;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Modules\Distribution\Services\PushService;
use RuntimeException;

/**
 * Breaking news alerts: the service worker (/sw.js) and the subscribe / unsubscribe calls made by
 * the theme's alert button (resources/themes/base/js/push.js).
 */
class PushController
{
    /** The service worker, served from the site's root so it may cover every page. */
    public function serviceWorker(): Response
    {
        return response((string) file_get_contents(resource_path('themes/base/js/sw.js')), 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function subscribe(Request $request, PushService $push): JsonResponse
    {
        if (! $this->sameSite($request)) {
            return response()->json(['ok' => false], 403);
        }

        try {
            $push->subscribe((array) $request->json()->all());
        } catch (ValidationException) {
            return response()->json(['ok' => false], 422);
        } catch (RuntimeException) {
            return response()->json(['ok' => false], 404); // web push is off on this site
        }

        return response()->json(['ok' => true], 201);
    }

    public function unsubscribe(Request $request, PushService $push): JsonResponse
    {
        if (! $this->sameSite($request)) {
            return response()->json(['ok' => false], 403);
        }

        $push->unsubscribe((string) $request->json('endpoint', ''));

        return response()->json(['ok' => true]);
    }

    /**
     * Sent by the site's own pages (no CSRF token, so pages stay cacheable): the browser's Origin
     * header must be this site.
     */
    protected function sameSite(Request $request): bool
    {
        $origin = (string) $request->headers->get('Origin', '');

        return $origin !== '' && parse_url($origin, PHP_URL_HOST) === $request->getHost();
    }
}
