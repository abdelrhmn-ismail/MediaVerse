{{-- "Developing": a breaking story that is still being updated (the newsroom's fast lane). --}}
@props(['article', 'class' => ''])

@if ($article->is_breaking)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded bg-red-600 px-2 py-0.5 text-xs font-bold uppercase tracking-wide text-white '.$class]) }}>
        <span class="h-1.5 w-1.5 animate-pulse rounded-full bg-white" aria-hidden="true"></span>
        Developing
    </span>
@endif
