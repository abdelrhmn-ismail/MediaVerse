@if ($latest->isNotEmpty())
    <section aria-labelledby="latest-heading">
        <h2 id="latest-heading" class="text-xl font-bold border-b-2 border-[var(--color-primary)] pb-2">Latest news</h2>
        <x-theme::article-list :articles="$latest" variant="horizontal" />
    </section>
@endif
