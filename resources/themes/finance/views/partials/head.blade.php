@php($theme = $theme ?? 'finance')
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<x-theme::seo-meta :meta="$meta ?? []" />
<x-theme::analytics-beacon />

@if (! empty($settings['branding']['favicon']) && isset($media))
    <link rel="icon" href="{{ $media($settings['branding']['favicon']) }}">
@endif

<link rel="preconnect" href="https://fonts.bunny.net">
<link rel="stylesheet" href="https://fonts.bunny.net/css?family=source-serif-4:400,600,700|inter:400,500,600,700,800&display=swap">

<style>
    :root {
        --color-primary: {{ $settings['branding']['primary_color'] ?? '#0e4d45' }};
        --color-accent: {{ $settings['branding']['accent_color'] ?? '#c2410c' }};
    }
</style>

@vite(["resources/themes/{$theme}/css/app.css", "resources/themes/{$theme}/js/app.js"])
