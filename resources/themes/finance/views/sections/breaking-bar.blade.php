@if (isset($breaking) && $breaking->isNotEmpty())
    <section aria-label="Breaking news" class="border-b border-gray-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-2 flex items-center gap-3 text-sm overflow-hidden">
            <span class="shrink-0 bg-[var(--color-accent)] px-2 py-0.5 text-[11px] font-bold uppercase tracking-wider text-white">Breaking</span>
            <ul class="ticker flex gap-6 overflow-x-auto whitespace-nowrap">
                @foreach ($breaking as $article)
                    <li><a href="{{ $article->url() }}" class="font-semibold hover:underline">{{ $article->title }}</a></li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
