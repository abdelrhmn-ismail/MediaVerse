@props(['meta' => []])

<title>{{ $meta['title'] ?? ($site->name ?? config('app.name')) }}</title>
@if (! empty($meta['description']))
    <meta name="description" content="{{ $meta['description'] }}">
@endif
@if (! empty($meta['robots']))
    <meta name="robots" content="{{ $meta['robots'] }}">
@endif
@if (! empty($meta['canonical']))
    <link rel="canonical" href="{{ $meta['canonical'] }}">
@endif
@if (! empty($meta['feed']))
    <link rel="alternate" type="application/rss+xml" title="{{ $site->name ?? config('app.name') }}" href="{{ $meta['feed'] }}">
@endif

{{-- Open Graph --}}
<meta property="og:site_name" content="{{ $meta['site_name'] ?? ($site->name ?? config('app.name')) }}">
<meta property="og:locale" content="en_US">
<meta property="og:type" content="{{ $meta['type'] ?? 'website' }}">
@if (! empty($meta['og_title'] ?? $meta['title'] ?? null))
    <meta property="og:title" content="{{ $meta['og_title'] ?? $meta['title'] }}">
@endif
@if (! empty($meta['og_description'] ?? $meta['description'] ?? null))
    <meta property="og:description" content="{{ $meta['og_description'] ?? $meta['description'] }}">
@endif
@if (! empty($meta['canonical']))
    <meta property="og:url" content="{{ $meta['canonical'] }}">
@endif
@if (! empty($meta['image']))
    <meta property="og:image" content="{{ $meta['image'] }}">
    @if (! empty($meta['image_alt']))
        <meta property="og:image:alt" content="{{ $meta['image_alt'] }}">
    @endif
@endif

{{-- Twitter / X card --}}
<meta name="twitter:card" content="{{ $meta['twitter_card'] ?? (! empty($meta['image']) ? 'summary_large_image' : 'summary') }}">
@if (! empty($meta['twitter_site']))
    <meta name="twitter:site" content="{{ $meta['twitter_site'] }}">
@endif
@if (! empty($meta['twitter_title'] ?? $meta['title'] ?? null))
    <meta name="twitter:title" content="{{ $meta['twitter_title'] ?? $meta['title'] }}">
@endif
@if (! empty($meta['twitter_description'] ?? $meta['description'] ?? null))
    <meta name="twitter:description" content="{{ $meta['twitter_description'] ?? $meta['description'] }}">
@endif
@if (! empty($meta['twitter_image'] ?? $meta['image'] ?? null))
    <meta name="twitter:image" content="{{ $meta['twitter_image'] ?? $meta['image'] }}">
@endif

@if (($meta['type'] ?? null) === 'article')
    @if (! empty($meta['published_time']))
        <meta property="article:published_time" content="{{ $meta['published_time'] }}">
    @endif
    @if (! empty($meta['modified_time']))
        <meta property="article:modified_time" content="{{ $meta['modified_time'] }}">
    @endif
    @if (! empty($meta['author']))
        <meta property="article:author" content="{{ $meta['author'] }}">
    @endif
    @if (! empty($meta['section']))
        <meta property="article:section" content="{{ $meta['section'] }}">
    @endif
    @foreach ($meta['tags'] ?? [] as $tag)
        <meta property="article:tag" content="{{ $tag }}">
    @endforeach
@endif

{{-- Search engine verification codes (Site settings → Verification) --}}
@foreach (['google' => 'google-site-verification', 'bing' => 'msvalidate.01', 'yandex' => 'yandex-verification', 'pinterest' => 'p:domain_verify', 'facebook_domain' => 'facebook-domain-verification'] as $key => $name)
    @if (! empty($settings['verification'][$key] ?? null))
        <meta name="{{ $name }}" content="{{ $settings['verification'][$key] }}">
    @endif
@endforeach

{{-- Structured data (JSON-LD), built by Modules\Seo\Services\StructuredDataService --}}
@if (! empty($meta['schema']))
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $meta['schema']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endif
