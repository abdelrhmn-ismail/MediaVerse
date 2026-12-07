@extends('theme::layouts.app')

{{-- A static page (About, Contact, ...). $page->template->value: default | full_width | contact --}}
@section('content')
    <article @class([
        'mx-auto px-4 pt-6 pb-10',
        'max-w-3xl' => $page->template->value === 'default',
        'max-w-7xl' => $page->template->value !== 'default',
    ])>
        <x-theme::breadcrumbs :items="[[$page->title, null]]" />

        <div class="mt-5">
            <x-theme::page-header :title="$page->title" :label="$site->name ?? null" />
        </div>

        @if ($page->template->value === 'contact')
            <div class="mt-8 grid gap-10 lg:grid-cols-3">
                <div class="prose lg:col-span-2">
                    {!! $page->bodyHtml() !!}
                </div>
                <x-theme::contact-details :contact="$settings['contact'] ?? []" :social="$settings['social'] ?? []" title="Contact the newsroom"
                    class="self-start border-t-4 border-[var(--color-primary)] bg-gray-50 p-5 [&_a]:text-[var(--color-primary)]" />
            </div>
        @else
            <div @class(['prose mt-8', 'max-w-none' => $page->template->value === 'full_width'])>
                {!! $page->bodyHtml() !!}
            </div>
        @endif

        <footer class="mt-10 border-t border-gray-900 pt-4 text-xs uppercase tracking-wide text-gray-500">
            Last updated <time datetime="{{ $page->updated_at?->toIso8601String() }}">{{ $page->updated_at?->format('M j, Y') }}</time>
        </footer>
    </article>
@endsection
