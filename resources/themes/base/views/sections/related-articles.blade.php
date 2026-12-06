@if (isset($related) && $related->isNotEmpty())
    <section aria-labelledby="related-heading">
        <h2 id="related-heading" class="text-xl font-bold border-b-2 border-[var(--color-primary)] pb-2">Related articles</h2>
        <div class="mt-4">
            <x-theme::article-list :articles="$related" variant="default" :columns="4" />
        </div>
    </section>
@endif
