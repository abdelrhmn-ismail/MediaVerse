@if (isset($mostRead) && $mostRead->isNotEmpty())
    <section aria-labelledby="most-read-heading">
        <h2 id="most-read-heading" class="text-xl font-bold border-b-2 border-[var(--color-primary)] pb-2">Most read</h2>
        <ol class="mt-2">
            @foreach ($mostRead as $article)
                <li class="flex gap-3 py-3 border-b border-gray-100 last:border-0">
                    <span class="text-2xl font-bold text-gray-300 w-8 shrink-0">{{ $loop->iteration }}</span>
                    <a href="{{ $article->url() }}" class="font-semibold leading-snug hover:text-[var(--color-primary)]">{{ $article->title }}</a>
                </li>
            @endforeach
        </ol>
    </section>
@endif
