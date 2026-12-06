@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-8">
        <x-theme::listing-header label="Topic" :title="$tag->name">
            @if ($tag->description)
                <p class="mt-3 font-serif italic text-[var(--ink-soft)]">{{ $tag->description }}</p>
            @endif
        </x-theme::listing-header>

        <x-theme::story-list :articles="$articles" empty="No stories on this topic yet." />
    </div>
@endsection
