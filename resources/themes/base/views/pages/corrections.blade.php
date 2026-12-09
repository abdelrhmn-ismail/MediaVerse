@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-8">
        <header class="border-b-2 border-[var(--color-primary)] pb-4">
            <h1 class="text-3xl font-bold">Corrections</h1>
            <p class="mt-2 text-gray-600">When we get something wrong, we correct the article with a dated note and list the correction here.</p>
        </header>

        @if ($corrections->isEmpty())
            <p class="py-12 text-center text-gray-500">No corrections so far.</p>
        @else
            <ul class="divide-y divide-gray-200">
                @foreach ($corrections as $correction)
                    <li class="py-4">
                        <time class="text-sm text-gray-500" datetime="{{ $correction->created_at->toIso8601String() }}">{{ $correction->created_at->format('F j, Y') }}</time>
                        <h2 class="mt-1 text-lg font-semibold"><a class="hover:underline" href="{{ $correction->article->url() }}">{{ $correction->article->title }}</a></h2>
                        <p class="mt-1 text-gray-700">{{ $correction->text }}</p>
                    </li>
                @endforeach
            </ul>
            <x-theme::pagination :paginator="$corrections" />
        @endif
    </div>
@endsection
