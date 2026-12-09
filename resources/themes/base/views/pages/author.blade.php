@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8">
        <header class="flex flex-col sm:flex-row gap-6 border-b-2 border-[var(--color-primary)] pb-6">
            <x-theme::image :src="$author->avatarUrl()" :alt="$author->name" :width="256" :height="256" sizes="128px" loading="eager" class="w-28 h-28 rounded-full object-cover" />
            <div>
                <h1 class="text-3xl font-bold">{{ $author->name }}</h1>
                @if ($author->job_title)
                    <p class="text-gray-500">{{ $author->job_title }}</p>
                @endif
                @if ($author->bio)
                    <p class="mt-3 max-w-2xl text-gray-700">{{ $author->bio }}</p>
                @endif
                @if (! empty(array_filter($author->social ?? [])))
                    <ul class="mt-3 flex flex-wrap gap-3 text-sm">
                        @foreach (array_filter($author->social) as $network => $url)
                            <li><a href="{{ $url }}" target="_blank" rel="noopener" class="text-[var(--color-primary)] hover:underline">{{ ucfirst($network) }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </header>

        @if ($articles->isEmpty())
            <p class="py-12 text-center text-gray-500">No articles by this author yet.</p>
        @else
            <x-theme::article-list :articles="$articles" variant="horizontal" />
            <x-theme::pagination :paginator="$articles" />
        @endif
    </div>
@endsection
