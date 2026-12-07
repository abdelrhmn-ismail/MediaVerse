@extends('theme::layouts.app')

{{-- A static page (About, Contact, ...). $page->template->value: default | full_width | contact --}}
@section('content')
    <article @class([
        'mx-auto px-4 py-8',
        'max-w-3xl' => $page->template->value === 'default',
        'max-w-6xl' => $page->template->value !== 'default',
    ])>
        <x-theme::breadcrumbs :items="[[$page->title, null]]" />

        <header class="mt-4">
            <h1 class="text-3xl sm:text-4xl font-bold leading-tight">{{ $page->title }}</h1>
        </header>

        @if ($page->template->value === 'contact')
            <div class="mt-8 grid gap-10 md:grid-cols-3">
                <div class="prose md:col-span-2">
                    {!! $page->bodyHtml() !!}
                </div>
                <x-theme::contact-details :contact="$settings['contact'] ?? []" :social="$settings['social'] ?? []" class="self-start rounded border border-gray-200 bg-gray-50 p-5" />
            </div>
        @else
            <div @class(['prose mt-8', 'max-w-none' => $page->template->value === 'full_width'])>
                {!! $page->bodyHtml() !!}
            </div>
        @endif

        <p class="mt-10 border-t border-gray-200 pt-4 text-sm text-gray-500">
            Last updated <time datetime="{{ $page->updated_at?->toIso8601String() }}">{{ $page->updated_at?->format('F j, Y') }}</time>
        </p>
    </article>
@endsection
