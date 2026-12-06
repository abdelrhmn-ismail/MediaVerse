@php($theme = $theme ?? 'news')
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<x-theme::seo-meta :meta="$meta ?? []" />
<x-theme::analytics-beacon />

@if (! empty($settings['branding']['favicon']) && isset($media))
    <link rel="icon" href="{{ $media($settings['branding']['favicon']) }}">
@endif

<link rel="preconnect" href="https://fonts.bunny.net">
<link rel="stylesheet" href="https://fonts.bunny.net/css?family=playfair-display:700,900|lora:400,400i,600|libre-franklin:400,600,700&display=swap">

<style>
    :root {
        --color-primary: {{ $settings['branding']['primary_color'] ?? '#b91c1c' }};
        --color-accent: {{ $settings['branding']['accent_color'] ?? '#1f2937' }};
    }
</style>

@vite(["resources/themes/{$theme}/css/app.css", "resources/themes/{$theme}/js/app.js"])
