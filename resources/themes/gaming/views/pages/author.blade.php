@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-5xl px-4 py-10">
        <header class="flex flex-col sm:flex-row items-start gap-6 rounded-2xl bg-zinc-900/70 p-6 ring-1 ring-white/10">
            @if ($author->avatarUrl())
                <x-theme::image :src="$author->avatarUrl()" :alt="$author->name" :width="256" :height="256" sizes="128px" loading="eager" class="w-28 h-28 rounded-2xl object-cover ring-2 ring-[var(--color-primary)]" />
            @else
                <span class="grid place-items-center w-28 h-28 rounded-2xl bg-gradient-to-br from-[var(--color-primary)] to-[var(--color-accent)] font-display text-5xl font-bold">{{ mb_substr($author->name, 0, 1) }}</span>
            @endif
            <div>
                <h1 class="font-display text-4xl font-bold">{{ $author->name }}</h1>
                @if ($author->job_title)
                    <p class="text-sm font-semibold uppercase tracking-wider text-[var(--color-accent)]">{{ $author->job_title }}</p>
                @endif
                @if ($author->bio)
                    <p class="mt-3 max-w-2xl text-zinc-300">{{ $author->bio }}</p>
                @endif
                @if (! empty(array_filter($author->social ?? [])))
                    <ul class="mt-4 flex flex-wrap gap-2 text-sm">
                        @foreach (array_filter($author->social) as $network => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener" class="rounded-full border border-white/15 px-3 py-1 hover:border-[var(--color-primary)]">{{ $network === 'x' ? 'X' : ucfirst($network) }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </header>

        <h2 class="mt-10 mb-5 font-display text-2xl font-bold uppercase tracking-wide">Latest from {{ $author->name }}</h2>
        @if ($articles->isEmpty())
            <p class="py-12 text-center text-zinc-500">No articles by this author yet.</p>
        @else
            <div class="space-y-4">
                @foreach ($articles as $article)
                    <x-theme::list-item :article="$article" />
                @endforeach
            </div>
            <x-theme::pagination :paginator="$articles" />
        @endif
    </div>
@endsection
