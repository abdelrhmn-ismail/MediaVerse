@if (isset($related) && $related->isNotEmpty())
    <section aria-labelledby="related-heading">
        <x-theme::section-title title="More like this" id="related-heading" />
        <x-theme::card-grid :articles="$related" :columns="4" />
    </section>
@endif
