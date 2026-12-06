@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-8">
        <x-theme::listing-header :label="$category->parent?->name" :title="$category->name">
            @if ($category->description)
                <p class="mt-3 font-serif italic text-[var(--ink-soft)]">{{ $category->description }}</p>
            @endif
            @if ($category->children->isNotEmpty())
                <ul class="ui mt-4 flex flex-wrap justify-center gap-x-5 gap-y-2 text-xs font-semibold uppercase tracking-widest">
                    @foreach ($category->children as $child)
                        <li><a href="{{ $child->url() }}" class="hover:text-[var(--color-primary)]">{{ $child->name }}</a></li>
                    @endforeach
                </ul>
            @endif
        </x-theme::listing-header>

        <x-theme::story-list :articles="$articles" empty="No stories in this section yet." />
    </div>
@endsection
