@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8">
        <header class="border-b-2 border-[var(--color-primary)] pb-4">
            <p class="text-sm uppercase tracking-wide text-gray-500">Tag</p>
            <h1 class="text-3xl font-bold">#{{ $tag->name }}</h1>
            @if ($tag->description)
                <p class="mt-2 text-gray-600">{{ $tag->description }}</p>
            @endif
        </header>

        @if ($articles->isEmpty())
            <p class="py-12 text-center text-gray-500">No articles with this tag yet.</p>
        @else
            <x-theme::article-list :articles="$articles" :heading="'Articles tagged '.$tag->name" variant="horizontal" />
            <x-theme::pagination :paginator="$articles" />
        @endif
    </div>
@endsection
