@if (isset($breaking) && $breaking->isNotEmpty())
    <div class="border-b border-red-500/30 bg-gradient-to-r from-red-600/20 via-red-600/10 to-transparent">
        <div class="mx-auto max-w-7xl px-4 py-2 flex items-center gap-3 overflow-hidden text-sm">
            <span class="shrink-0 rounded-md bg-red-600 px-2 py-0.5 text-[11px] font-black uppercase tracking-widest animate-pulse">Live</span>
            <ul class="flex gap-6 overflow-x-auto whitespace-nowrap">
                @foreach ($breaking as $article)
                    <li><a href="{{ $article->url() }}" class="font-semibold text-zinc-100 hover:text-[var(--color-accent)]">{{ $article->title }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
