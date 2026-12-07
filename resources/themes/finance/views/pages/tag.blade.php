@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6">
        <x-theme::page-header :title="$tag->name" label="Topic" :description="$tag->description" />

        <div class="max-w-5xl">
            @if ($articles->isEmpty())
                <p class="py-16 text-center text-gray-500">No articles on this topic yet.</p>
            @else
                <x-theme::article-list :articles="$articles" :heading="'Articles tagged '.$tag->name" variant="timeline" />
                <x-theme::pagination :paginator="$articles" />
            @endif
        </div>
    </div>
@endsection
