@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8">
        @if ($category->parent)
            <x-theme::breadcrumbs :items="[[$category->parent->name, $category->parent->url()], [$category->name, null]]" />
        @endif

        <header class="mt-2 border-b-2 pb-4" style="border-color: {{ $category->color ?: 'var(--color-primary)' }}">
            <h1 class="text-3xl font-bold">{{ $category->name }}</h1>
            @if ($category->description)
                <p class="mt-2 text-gray-600">{{ $category->description }}</p>
            @endif
            @if ($category->children->isNotEmpty())
                <ul class="mt-4 flex flex-wrap gap-2">
                    @foreach ($category->children as $child)
                        <li><a href="{{ $child->url() }}" class="inline-block rounded-full border border-gray-300 px-3 py-1 text-sm hover:bg-gray-50">{{ $child->name }}</a></li>
                    @endforeach
                </ul>
            @endif
        </header>

        @if ($articles->isEmpty())
            <p class="py-12 text-center text-gray-500">No articles in this section yet.</p>
        @else
            <x-theme::article-list :articles="$articles" :heading="'Latest in '.$category->name" variant="horizontal" />
            <x-theme::pagination :paginator="$articles" />
        @endif
    </div>
@endsection
