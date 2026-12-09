@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6">
        <header class="flex flex-col sm:flex-row gap-6 border-b border-gray-900 pb-6">
            <x-theme::image :src="$author->avatarUrl()" :alt="$author->name" :width="256" :height="256" sizes="128px" loading="eager" class="w-24 h-24 rounded-full object-cover" />
            <div>
                <p class="kicker">Author</p>
                <h1 class="headline mt-1 text-4xl">{{ $author->name }}</h1>
                @if ($author->job_title)
                    <p class="mt-1 text-sm font-semibold text-gray-600">{{ $author->job_title }}</p>
                @endif
                @if ($author->bio)
                    <p class="mt-3 max-w-2xl font-serif text-lg text-gray-700">{{ $author->bio }}</p>
                @endif
                @if (! empty(array_filter($author->social ?? [])))
                    <ul class="mt-3 flex flex-wrap gap-4 text-sm font-semibold">
                        @foreach (array_filter($author->social) as $network => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener" class="text-[var(--color-primary)] hover:underline">{{ ucfirst($network) }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </header>

        <div class="max-w-5xl">
            <h2 class="section-title mt-8">Latest from {{ $author->name }}</h2>
            @if ($articles->isEmpty())
                <p class="py-16 text-center text-gray-500">No articles by this author yet.</p>
            @else
                <x-theme::article-list :articles="$articles" variant="timeline" />
                <x-theme::pagination :paginator="$articles" />
            @endif
        </div>
    </div>
@endsection
