@extends('theme::layouts.app')

@section('content')
    @include('theme::sections.breaking-bar')

    <div class="mx-auto max-w-7xl px-4 py-6 space-y-12">
        @include('theme::sections.home-top')
        @include('theme::sections.most-read')
        @include('theme::sections.category-sections')
        @include('theme::sections.more-news')
    </div>
@endsection
