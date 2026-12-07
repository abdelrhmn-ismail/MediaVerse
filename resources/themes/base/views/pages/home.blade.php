@extends('theme::layouts.app')

@section('content')
    {{-- The page's main heading for search engines and screen readers; the masthead shows the name visually. --}}
    <h1 class="sr-only">{{ $site->name }}@if (! empty($settings['branding']['tagline'])) – {{ $settings['branding']['tagline'] }}@endif</h1>
    @include('theme::sections.breaking-bar')

    <div class="mx-auto max-w-6xl px-4 py-8 space-y-12">
        @include('theme::sections.home-hero')

        <div class="grid gap-10 lg:grid-cols-3">
            <div class="lg:col-span-2">
                @include('theme::sections.latest')
            </div>
            <div>
                @include('theme::sections.most-read')
            </div>
        </div>

        @include('theme::sections.category-sections')
    </div>
@endsection
