@props(['title', 'url' => null, 'id' => null])

<div class="mb-5 flex items-end justify-between gap-4">
    <h2 @if ($id) id="{{ $id }}" @endif class="font-display text-2xl md:text-3xl font-bold uppercase tracking-wide">
        <span class="mr-2 inline-block h-6 w-1.5 translate-y-0.5 rounded-full bg-gradient-to-b from-[var(--color-primary)] to-[var(--color-accent)]"></span>{{ $title }}
    </h2>
    @if ($url)
        <a href="{{ $url }}" class="text-sm font-semibold text-[var(--color-accent)] hover:underline">View all →</a>
    @endif
</div>
