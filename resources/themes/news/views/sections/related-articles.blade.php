@if (isset($related) && $related->isNotEmpty())
    <section aria-labelledby="related-heading">
        <x-theme::section-heading title="Related coverage" id="related-heading" />
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4 cols-ruled">
            @foreach ($related as $item)
                <x-theme::article-card :article="$item" variant="default" :showExcerpt="false" />
            @endforeach
        </div>
    </section>
@endif
