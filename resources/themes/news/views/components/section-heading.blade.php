{{-- Section title between rules, like a newspaper page header. --}}
@props(['title', 'url' => null, 'id' => null])

<div {{ $attributes->merge(['class' => 'section-heading']) }}>
    <h2 @if ($id) id="{{ $id }}" @endif class="headline text-2xl">
        @if ($url)
            <a href="{{ $url }}" class="hover:text-[var(--color-primary)]">{{ $title }}</a>
        @else
            {{ $title }}
        @endif
    </h2>
    @if ($url)
        <a href="{{ $url }}" class="ui text-xs uppercase tracking-widest text-[var(--muted)] hover:text-[var(--color-primary)]">More &rsaquo;</a>
    @endif
</div>
