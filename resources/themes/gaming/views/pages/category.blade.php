@extends('theme::layouts.app')

@section('content')
    <header class="relative overflow-hidden border-b border-white/10">
        <div class="absolute inset-0 bg-gradient-to-r from-[var(--color-primary)]/40 via-zinc-950 to-[var(--color-accent)]/25"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-12 md:py-16">
            <x-theme::breadcrumbs :items="array_values(array_filter([
                $category->parent ? [$category->parent->name, $category->parent->url()] : null,
                [$category->name, null],
            ]))" />
            <h1 class="mt-3 font-display text-5xl md:text-7xl font-bold uppercase tracking-wide">{{ $category->name }}</h1>
            @if ($category->description)
                <p class="mt-3 max-w-2xl text-zinc-300">{{ $category->description }}</p>
            @endif
            @if ($category->children->isNotEmpty())
                <div class="mt-6 flex flex-wrap gap-2">
                    @foreach ($category->children as $child)
                        <x-theme::platform-chip :category="$child" class="!text-xs !px-3 !py-1" />
                    @endforeach
                </div>
            @endif
        </div>
    </header>

    <div class="mx-auto max-w-7xl px-4 py-10">
        @if ($articles->isEmpty())
            <p class="py-16 text-center text-zinc-500">Nothing here yet. Check back soon.</p>
        @else
            <h2 class="sr-only">Latest in {{ $category->name }}</h2>
            @if ($articles->onFirstPage())
                <div class="mb-5">
                    <x-theme::game-card :article="$articles->first()" size="hero" :eager="true" />
                </div>
                <x-theme::card-grid :articles="$articles->getCollection()->skip(1)" />
            @else
                <x-theme::card-grid :articles="$articles" />
            @endif
            <x-theme::pagination :paginator="$articles" />
        @endif
    </div>
@endsection
