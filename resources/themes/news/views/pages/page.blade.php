@extends('theme::layouts.app')

{{-- A static page (About, Contact, ...). $page->template->value: default | full_width | contact --}}
@section('content')
    <article @class([
        'mx-auto px-4 pt-8 pb-12',
        'max-w-3xl' => $page->template->value === 'default',
        'max-w-7xl' => $page->template->value !== 'default',
    ])>
        <x-theme::listing-header :title="$page->title" :label="$site->name ?? null" />

        @if ($page->template->value === 'contact')
            <div class="mt-10 grid gap-10 lg:grid-cols-3">
                <div class="news-prose lg:col-span-2">
                    {!! $page->bodyHtml() !!}
                </div>
                <x-theme::contact-details :contact="$settings['contact'] ?? []" :social="$settings['social'] ?? []" title="Write to the editors"
                    class="ui self-start border border-[var(--ink)] p-5 [&_h2]:font-serif [&_h2]:text-xl" />
            </div>
        @else
            <div class="news-prose mt-10">
                {!! $page->bodyHtml() !!}
            </div>
        @endif

        <footer class="ui mt-10 border-t-4 border-double border-[var(--ink)] pt-4 text-sm text-[var(--muted)]">
            Last updated <time datetime="{{ $page->updated_at?->toIso8601String() }}">{{ $page->updated_at?->format('F j, Y') }}</time>
        </footer>
    </article>
@endsection
