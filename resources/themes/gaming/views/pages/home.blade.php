@extends('theme::layouts.app')

@section('content')
    {{-- The page's main heading for search engines and screen readers; the masthead shows the name visually. --}}
    <h1 class="sr-only">{{ $site->name }}@if (! empty($settings['branding']['tagline'])) – {{ $settings['branding']['tagline'] }}@endif</h1>
    @include('theme::sections.breaking-bar')

    <div class="mx-auto max-w-7xl px-4 py-8 space-y-14">
        @include('theme::sections.hero')
        @include('theme::sections.trending')
        @include('theme::sections.latest')
        @include('theme::sections.category-rows')
    </div>
@endsection
