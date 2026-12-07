@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-5xl px-4 py-10">
        <header class="mb-8">
            <p class="text-xs font-bold uppercase tracking-widest text-[var(--color-accent)]">Tag</p>
            <h1 class="mt-1 font-display text-5xl font-bold">#{{ $tag->name }}</h1>
            @if ($tag->description)
                <p class="mt-2 text-zinc-400">{{ $tag->description }}</p>
            @endif
        </header>

        @if ($articles->isEmpty())
            <p class="py-16 text-center text-zinc-500">No articles with this tag yet.</p>
        @else
            <h2 class="sr-only">Articles tagged {{ $tag->name }}</h2>
            <div class="space-y-4">
                @foreach ($articles as $article)
                    <x-theme::list-item :article="$article" />
                @endforeach
            </div>
            <x-theme::pagination :paginator="$articles" />
        @endif
    </div>
@endsection
