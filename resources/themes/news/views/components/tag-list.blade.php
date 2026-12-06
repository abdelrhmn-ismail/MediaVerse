@props(['tags'])

@if ($tags->isNotEmpty())
    <ul class="ui flex flex-wrap items-center gap-2 text-xs uppercase tracking-wider">
        <li class="font-bold mr-1">Topics</li>
        @foreach ($tags as $tag)
            <li><a href="{{ $tag->url() }}" class="border border-[var(--ink)] px-2 py-1 hover:bg-[var(--ink)] hover:text-[var(--paper)]">{{ $tag->name }}</a></li>
        @endforeach
    </ul>
@endif
