{{-- Lead featured article full width, then the next featured ones in a row. --}}
@if ($featured->isNotEmpty())
    <section aria-label="Featured" class="space-y-5">
        <h2 class="sr-only">Top stories</h2>
        <x-theme::game-card :article="$featured->first()" size="hero" :eager="true" />

        @if ($featured->count() > 1)
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($featured->skip(1)->take(4) as $article)
                    <x-theme::game-card :article="$article" size="sm" />
                @endforeach
            </div>
        @endif
    </section>
@endif
