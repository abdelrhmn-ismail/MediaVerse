<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#09090b">

<x-theme::seo-meta :meta="$meta ?? []" />
<x-theme::analytics-beacon />

@if (! empty($settings['branding']['favicon']) && isset($media))
    <link rel="icon" href="{{ $media($settings['branding']['favicon']) }}">
@endif

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=rajdhani:600,700|inter:400,500,600&display=swap" rel="stylesheet">

<style>
    :root {
        --color-primary: {{ $settings['branding']['primary_color'] ?? '#8b5cf6' }};
        --color-accent: {{ $settings['branding']['accent_color'] ?? '#22d3ee' }};
    }
</style>

@vite(['resources/themes/gaming/css/app.css', 'resources/themes/gaming/js/app.js'])
