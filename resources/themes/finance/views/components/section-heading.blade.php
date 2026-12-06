@props(['title', 'url' => null, 'id' => null])

<div class="section-title flex items-baseline justify-between">
    <h2 @if ($id) id="{{ $id }}" @endif>
        @if ($url)
            <a href="{{ $url }}" class="hover:underline">{{ $title }}</a>
        @else
            {{ $title }}
        @endif
    </h2>
    @if ($url)
        <a href="{{ $url }}" class="text-[11px] font-semibold normal-case tracking-normal text-[var(--color-primary)] hover:underline">More {{ $title }} →</a>
    @endif
</div>
