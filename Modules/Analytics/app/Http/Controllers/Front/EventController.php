<?php

declare(strict_types=1);

namespace Modules\Analytics\Http\Controllers\Front;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Modules\Analytics\Enums\EventType;
use Modules\Analytics\Services\TrackingConsent;
use Modules\Analytics\Services\TrackingService;

/**
 * Receives goals the browser reports (analytics.js): outbound link clicks and share-button clicks.
 */
class EventController
{
    public function __invoke(Request $request, TrackingService $tracking, TrackingConsent $consent): Response
    {
        $data = $request->validate([
            'id' => ['required', 'uuid'],
            'n' => ['required', Rule::in([EventType::OutboundClick->value, EventType::ShareClick->value])],
            'u' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($consent->allows($request)) {
            $tracking->recordClientGoal($data['id'], EventType::from($data['n']), $data['u'] ?? null);
        }

        return response()->noContent();
    }
}
