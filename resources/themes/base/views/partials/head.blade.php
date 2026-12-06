@php($theme = $theme ?? 'base')
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<x-theme::seo-meta :meta="$meta ?? []" />
<x-theme::analytics-beacon />

@if (! empty($settings['branding']['favicon']) && isset($media))
    <link rel="icon" href="{{ $media($settings['branding']['favicon']) }}">
@endif

<style>
    :root {
        --color-primary: {{ $settings['branding']['primary_color'] ?? '#1d4ed8' }};
        --color-accent: {{ $settings['branding']['accent_color'] ?? '#f59e0b' }};
    }
</style>

@vite(["resources/themes/{$theme}/css/app.css", "resources/themes/{$theme}/js/app.js"])
