@props(['tags'])

@if ($tags->isNotEmpty())
    <ul class="flex flex-wrap gap-2" aria-label="Tags">
        @foreach ($tags as $tag)
            <li><a href="{{ $tag->url() }}" class="inline-block rounded-full border border-white/15 bg-white/5 px-3 py-1 text-sm text-zinc-300 hover:border-[var(--color-accent)] hover:text-white">#{{ $tag->name }}</a></li>
        @endforeach
    </ul>
@endif
