@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-8">
        <x-theme::listing-header :label="$author->job_title ?: 'Correspondent'" :title="$author->name">
            <x-theme::image :src="$author->avatarUrl()" :alt="$author->name" :width="256" :height="256" sizes="128px" loading="eager" class="mx-auto mt-4 w-24 h-24 rounded-full object-cover grayscale" />
            @if ($author->bio)
                <p class="mx-auto mt-4 max-w-2xl font-serif leading-relaxed text-[var(--ink-soft)]">{{ $author->bio }}</p>
            @endif
            @if (! empty(array_filter($author->social ?? [])))
                <ul class="ui mt-3 flex flex-wrap justify-center gap-4 text-xs uppercase tracking-widest">
                    @foreach (array_filter($author->social) as $network => $url)
                        <li><a href="{{ $url }}" target="_blank" rel="noopener" class="hover:text-[var(--color-primary)]">{{ ucfirst($network) }}</a></li>
                    @endforeach
                </ul>
            @endif
        </x-theme::listing-header>

        <x-theme::story-list :articles="$articles" empty="No stories by this writer yet." />
    </div>
@endsection
