@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6">
        @if ($category->parent)
            <x-theme::breadcrumbs :items="[[$category->parent->name, $category->parent->url()], [$category->name, null]]" />
        @endif

        <x-theme::page-header :title="$category->name" :description="$category->description" class="mt-2">
            @if ($category->children->isNotEmpty())
                <ul class="mt-4 flex flex-wrap gap-x-5 gap-y-1 text-sm font-semibold">
                    @foreach ($category->children as $child)
                        <li><a href="{{ $child->url() }}" class="text-[var(--color-primary)] hover:underline">{{ $child->name }}</a></li>
                    @endforeach
                </ul>
            @endif
        </x-theme::page-header>

        @if ($articles->isEmpty())
            <p class="py-16 text-center text-gray-500">No articles in this section yet.</p>
        @else
            @if ($articles->onFirstPage() && ($lead = $articles->first()))
                @include('theme::sections.category-lead', ['article' => $lead])
                <div class="max-w-5xl">
                    <x-theme::article-list :articles="$articles->getCollection()->skip(1)" :heading="'Latest in '.$category->name" variant="timeline" />
                </div>
            @else
                <div class="max-w-5xl">
                    <x-theme::article-list :articles="$articles" :heading="'Latest in '.$category->name" variant="timeline" />
                </div>
            @endif
            <x-theme::pagination :paginator="$articles" />
        @endif
    </div>
@endsection
