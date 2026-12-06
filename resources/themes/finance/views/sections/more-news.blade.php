@if (isset($latest) && $latest->count() > 8)
    <section aria-labelledby="more-news">
        <x-theme::section-heading title="More news" id="more-news" />
        <x-theme::article-list :articles="$latest->skip(8)" variant="timeline" />
    </section>
@endif
