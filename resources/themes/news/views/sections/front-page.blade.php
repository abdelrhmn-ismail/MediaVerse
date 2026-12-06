{{-- Front page: lead story wide, second stories in ruled columns, latest column. --}}
@php($lead = $featured->first())
@if ($lead)
    <section aria-label="Top stories" class="grid gap-8 lg:grid-cols-12">
        <div class="lg:col-span-6 lg:pr-8 lg:border-r lg:border-[var(--rule)]">
            <x-theme::article-card :article="$lead" variant="lead" />
        </div>

        <div class="lg:col-span-3 lg:pr-8 lg:border-r lg:border-[var(--rule)] space-y-6">
            @foreach ($featured->skip(1)->take(2) as $story)
                <x-theme::article-card :article="$story" variant="default" />
            @endforeach
        </div>

        <div class="lg:col-span-3">
            <h2 class="rule-title">Latest</h2>
            @foreach ($latest->take(7) as $story)
                <x-theme::article-card :article="$story" variant="compact" />
            @endforeach
        </div>
    </section>

    @if ($featured->count() > 3)
        <section aria-label="More top stories" class="mt-10 pt-6 border-t-4 border-double border-[var(--ink)] grid gap-6 sm:grid-cols-2 lg:grid-cols-4 cols-ruled [&>article]:border-b-0 [&>article]:py-0">
            @foreach ($featured->skip(3) as $story)
                <x-theme::article-card :article="$story" variant="text" />
            @endforeach
            @foreach ($latest->skip(7)->take(4 - min(4, $featured->count() - 3)) as $story)
                <x-theme::article-card :article="$story" variant="text" />
            @endforeach
        </section>
    @endif
@endif
