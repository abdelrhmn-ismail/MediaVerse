@props(['title', 'label' => null, 'description' => null])

<header class="border-b border-gray-900 pb-4">
    @if ($label)
        <p class="kicker">{{ $label }}</p>
    @endif
    <h1 class="headline mt-1 text-4xl sm:text-5xl">{{ $title }}</h1>
    @if ($description)
        <p class="mt-3 max-w-3xl font-serif text-lg text-gray-600">{{ $description }}</p>
    @endif
    {{ $slot }}
</header>
