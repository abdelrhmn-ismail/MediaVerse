@if (isset($breaking) && $breaking->isNotEmpty())
    <section aria-label="Breaking news" class="bg-red-600 text-white">
        <div class="mx-auto max-w-6xl px-4 py-2 flex gap-3 text-sm overflow-hidden">
            <span class="shrink-0 font-bold uppercase">Breaking</span>
            <ul class="flex gap-6 overflow-x-auto whitespace-nowrap">
                @foreach ($breaking as $article)
                    <li><a href="{{ $article->url() }}" class="hover:underline">{{ $article->title }}</a></li>
                @endforeach
            </ul>
        </div>
    </section>
@endif
