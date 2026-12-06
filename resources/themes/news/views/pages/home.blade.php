@extends('theme::layouts.app')

@section('content')
    @include('theme::sections.breaking-bar')

    <div class="mx-auto max-w-7xl px-4 py-8 space-y-14">
        @include('theme::sections.front-page')
        @include('theme::sections.most-read')
        @include('theme::sections.category-sections')
    </div>
@endsection
