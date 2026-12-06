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

<meta property="og:site_name" content="{{ $site->name ?? config('app.name') }}">
<meta property="og:type" content="{{ $meta['type'] ?? 'website' }}">
@if (! empty($meta['title']))
    <meta property="og:title" content="{{ $meta['title'] }}">
@endif
@if (! empty($meta['description']))
    <meta property="og:description" content="{{ $meta['description'] }}">
@endif
@if (! empty($meta['canonical']))
    <meta property="og:url" content="{{ $meta['canonical'] }}">
@endif
@if (! empty($meta['image']))
    <meta property="og:image" content="{{ $meta['image'] }}">
@endif

<meta name="twitter:card" content="{{ ! empty($meta['image']) ? 'summary_large_image' : 'summary' }}">
@if (! empty($meta['title']))
    <meta name="twitter:title" content="{{ $meta['title'] }}">
@endif
@if (! empty($meta['description']))
    <meta name="twitter:description" content="{{ $meta['description'] }}">
@endif
@if (! empty($meta['image']))
    <meta name="twitter:image" content="{{ $meta['image'] }}">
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
