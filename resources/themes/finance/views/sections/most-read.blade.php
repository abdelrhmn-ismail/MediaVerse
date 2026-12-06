@if (isset($mostRead) && $mostRead->isNotEmpty())
    <section aria-labelledby="most-read">
        <x-theme::section-heading title="Most read" id="most-read" />
        <ol class="mt-3 grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($mostRead as $article)
                <li class="flex gap-3">
                    <span class="font-serif text-3xl font-bold leading-none text-[var(--color-primary)]/30 tabular-nums" aria-hidden="true">{{ $loop->iteration }}</span>
                    <div>
                        <x-theme::kicker :category="$article->category" />
                        <a href="{{ $article->url() }}" class="headline mt-0.5 block text-[0.9375rem]">{{ $article->title }}</a>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>
@endif
