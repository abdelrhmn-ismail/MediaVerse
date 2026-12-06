{{-- Header of a listing page (category, tag, author, search). --}}
@props(['label' => null, 'title'])

<header {{ $attributes->merge(['class' => 'text-center border-b-4 border-double border-[var(--ink)] pb-6']) }}>
    @if ($label)
        <p class="kicker">{{ $label }}</p>
    @endif
    <h1 class="headline mt-2 text-4xl sm:text-5xl">{{ $title }}</h1>
    {{ $slot }}
</header>
