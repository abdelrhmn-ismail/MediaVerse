{{-- Horizontal, scrollable row of cards (snaps on mobile). --}}
@props(['articles'])

<div class="-mx-4 px-4 flex gap-4 overflow-x-auto snap-x snap-mandatory pb-2 scrollbar-thin">
    @foreach ($articles as $article)
        <div class="snap-start shrink-0 w-[78%] sm:w-[45%] lg:w-[23.5%]">
            <x-theme::game-card :article="$article" size="md" />
        </div>
    @endforeach
</div>
