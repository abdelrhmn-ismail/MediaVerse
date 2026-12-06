@extends('theme::layouts.app')

@section('content')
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
