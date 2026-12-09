{{--
    Breaking news alerts (web push). Shown only when the site has web push on ($pushKey, given by
    the Distribution module's PushComposer) and the browser supports it: the button stays hidden
    until resources/themes/base/js/push.js (imported by every theme's js/app.js) shows it.
--}}
@props([
    'tone' => 'light', // light | dark (on dark footers)
])

@if (! empty($pushKey))
    <button type="button" hidden data-push-button data-push-key="{{ $pushKey }}"
            data-label-on="Get breaking news alerts" data-label-off="Turn off breaking news alerts"
            aria-pressed="false"
            {{ $attributes->class([
                'inline-flex items-center gap-2 rounded border px-3 py-1.5 text-sm font-semibold disabled:opacity-60',
                'border-white/20 text-white hover:bg-white/10' => $tone === 'dark',
                'border-gray-300 text-gray-800 hover:bg-gray-100' => $tone !== 'dark',
            ]) }}>Get breaking news alerts</button>
@endif
