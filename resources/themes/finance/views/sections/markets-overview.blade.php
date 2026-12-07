{{-- Home page markets overview: one compact table per group. Only when the site has markets on. --}}
@if (! empty($markets['groups']))
    <section aria-labelledby="markets-overview">
        <x-theme::section-heading title="Markets" id="markets-overview" :url="$markets['page'] ? $markets['url'] : null" />

        <div class="mt-3 grid gap-x-8 gap-y-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            @foreach ($markets['groups'] as $group)
                <div>
                    <h3 class="kicker">{{ $group['label'] }}</h3>
                    <x-theme::market-table :items="$group['items']" :caption="$group['label']" compact class="mt-1 text-[13px]" />
                </div>
            @endforeach
        </div>

        <x-theme::market-status :markets="$markets" class="mt-3" />
    </section>
@endif
