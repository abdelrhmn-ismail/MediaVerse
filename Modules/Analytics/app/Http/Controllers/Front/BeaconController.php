<?php

declare(strict_types=1);

namespace Modules\Analytics\Http\Controllers\Front;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Modules\Analytics\Services\TrackingService;

/**
 * Receives the engagement beacon (navigator.sendBeacon) when a visitor hides or leaves a page.
 */
class BeaconController
{
    public function __invoke(Request $request, TrackingService $tracking): Response
    {
        $data = $request->validate([
            'id' => ['required', 'uuid'],
            't' => ['required', 'integer', 'min:0'],
            's' => ['nullable', 'integer', 'min:0', 'max:100'],
            'w' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'h' => ['nullable', 'integer', 'min:1', 'max:65535'],
        ]);

        $tracking->recordEngagement(
            $data['id'],
            (int) $data['t'],
            (int) ($data['s'] ?? 0),
            isset($data['w']) ? (int) $data['w'] : null,
            isset($data['h']) ? (int) $data['h'] : null,
        );

        return response()->noContent();
    }
}
