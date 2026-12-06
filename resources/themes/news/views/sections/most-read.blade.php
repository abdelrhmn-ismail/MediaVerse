@if (isset($mostRead) && $mostRead->isNotEmpty())
    <section aria-labelledby="most-read-heading" class="most-read">
        <x-theme::section-heading title="Most read" id="most-read-heading" />
        <ol class="grid gap-x-8 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($mostRead as $item)
                <li class="flex gap-3 py-3 border-b border-[var(--rule)] lg:border-b-0 lg:border-r lg:pr-4 last:border-0">
                    <span class="most-read-number">{{ $loop->iteration }}</span>
                    <a href="{{ $item->url() }}" class="headline text-base leading-snug hover:underline decoration-1 underline-offset-4">{{ $item->title }}</a>
                </li>
            @endforeach
        </ol>
    </section>
@endif
