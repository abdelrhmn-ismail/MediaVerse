@if ($latest->isNotEmpty())
    <section aria-labelledby="latest-heading">
        <x-theme::section-title title="Latest" id="latest-heading" />
        <x-theme::card-grid :articles="$latest" :columns="4" />
    </section>
@endif
