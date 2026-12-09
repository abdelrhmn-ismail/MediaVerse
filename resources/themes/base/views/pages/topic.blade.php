@extends('theme::layouts.app')

@section('content')
    <div class="mx-auto max-w-6xl px-4 py-8">
        <header class="border-b-2 border-[var(--color-primary)] pb-4">
            <p class="text-sm uppercase tracking-wide text-gray-500">Topic</p>
            <h1 class="text-3xl font-bold">{{ $topic->name }}</h1>

            @if ($quote)
                <p class="mt-3 flex flex-wrap items-baseline gap-x-3 text-lg">
                    <span class="font-semibold">{{ $quote['name'] }}</span>
                    <span class="font-bold tabular-nums">{{ $quote['price'] }}</span>
                    @if ($quote['changePercent'])
                        <span @class(['tabular-nums', 'text-green-700' => $quote['direction'] === 'up', 'text-red-700' => $quote['direction'] === 'down', 'text-gray-500' => $quote['direction'] === 'flat'])>{{ $quote['changePercent'] }}</span>
                    @endif
                    @if ($quote['isDemo'])
                        <span class="text-xs text-gray-500">Demo prices</span>
                    @elseif ($quote['quotedAt'])
                        <time class="text-xs text-gray-500" datetime="{{ $quote['quotedAt']->toIso8601String() }}">{{ $quote['quotedAt']->format('M j, H:i') }} UTC</time>
                    @endif
                </p>
            @endif

            @if ($topic->intro)
                <div class="prose mt-4 max-w-3xl text-gray-700">{!! $topic->intro !!}</div>
            @endif
        </header>

        @if ($articles->isEmpty())
            <p class="py-12 text-center text-gray-500">No articles on this topic yet.</p>
        @else
            <x-theme::article-list :articles="$articles" :heading="'Latest on '.$topic->name" variant="horizontal" />
            <x-theme::pagination :paginator="$articles" />
        @endif
    </div>
@endsection
