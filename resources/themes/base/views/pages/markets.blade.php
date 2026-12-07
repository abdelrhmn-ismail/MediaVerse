@extends('theme::layouts.app')

{{-- /markets: every active instrument by group ($markets, see resources/themes/README.md). --}}
@section('content')
    <div class="mx-auto max-w-5xl px-4 py-10">
        <h1 class="text-3xl font-bold">Markets</h1>
        <x-theme::market-status :markets="$markets" class="mt-2" />

        @forelse ($markets['groups'] ?? [] as $group)
            <section aria-labelledby="markets-{{ $group['key'] }}" class="mt-10">
                <h2 id="markets-{{ $group['key'] }}" class="text-xl font-bold border-b-2 border-[var(--color-primary)] pb-2">{{ $group['label'] }}</h2>
                <x-theme::market-table :items="$group['items']" :caption="$group['label']" class="mt-2" />
            </section>
        @empty
            <p class="mt-8 opacity-70">No market prices yet.</p>
        @endforelse
    </div>
@endsection
