@if (isset($related) && $related->isNotEmpty())
    <section aria-labelledby="related-heading">
        <x-theme::section-heading title="Read next" id="related-heading" />
        <div class="mt-4">
            <x-theme::article-list :articles="$related" variant="default" :columns="4" />
        </div>
    </section>
@endif
