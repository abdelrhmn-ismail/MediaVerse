@extends('theme::layouts.app')

@section('content')
    {{-- The page's main heading for search engines and screen readers; the masthead shows the name visually. --}}
    <h1 class="sr-only">{{ $site->name }}@if (! empty($settings['branding']['tagline'])) – {{ $settings['branding']['tagline'] }}@endif</h1>
    @include('theme::sections.breaking-bar')

    <div class="mx-auto max-w-7xl px-4 py-6 space-y-12">
        @include('theme::sections.home-top')
        @include('theme::sections.markets-overview')
        @include('theme::sections.most-read')
        @include('theme::sections.category-sections')
        @include('theme::sections.more-news')
    </div>
@endsection
