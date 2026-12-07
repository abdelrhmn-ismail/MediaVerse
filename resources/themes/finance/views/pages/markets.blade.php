@extends('theme::layouts.app')

{{-- /markets: every active instrument by group. --}}
@section('content')
    <div class="mx-auto max-w-7xl px-4 py-6">
        <x-theme::page-header title="Markets" label="Data" description="Stock indices, shares, currencies, commodities and crypto at a glance.">
            <x-theme::market-status :markets="$markets" class="mt-3" />
        </x-theme::page-header>

        @if (empty($markets['groups']))
            <p class="mt-8 text-gray-500">No market prices yet.</p>
        @else
            <div class="mt-8 grid gap-x-10 gap-y-10 lg:grid-cols-2">
                @foreach ($markets['groups'] as $group)
                    <section aria-labelledby="markets-{{ $group['key'] }}">
                        <x-theme::section-heading :title="$group['label']" :id="'markets-'.$group['key']" />
                        <x-theme::market-table :items="$group['items']" :caption="$group['label']" class="mt-2" />
                    </section>
                @endforeach
            </div>
        @endif
    </div>
@endsection
