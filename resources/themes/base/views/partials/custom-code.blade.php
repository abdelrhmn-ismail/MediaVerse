{{-- Custom code the site's editors saved under Settings → Header & footer (analytics, ads, verification tags). Printed as is. --}}
@if (! empty($settings['code'][$region] ?? null))
{!! $settings['code'][$region] !!}
@endif
