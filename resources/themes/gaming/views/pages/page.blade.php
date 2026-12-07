@extends('theme::layouts.app')

{{-- A static page (About, Contact, ...). $page->template->value: default | full_width | contact --}}
@section('content')
    <article>
        <header class="relative isolate overflow-hidden border-b border-white/10">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-[var(--color-primary)]/40 via-zinc-950 to-[var(--color-accent)]/30"></div>
            <div class="mx-auto max-w-5xl px-4 pt-16 pb-10 md:pt-24">
                <x-theme::breadcrumbs :items="[[$page->title, null]]" />
                <h1 class="mt-4 font-display text-4xl md:text-6xl font-bold uppercase leading-[1.05]">{{ $page->title }}</h1>
            </div>
        </header>

        <div @class([
            'mx-auto px-4 py-10',
            'max-w-3xl' => $page->template->value === 'default',
            'max-w-7xl' => $page->template->value !== 'default',
        ])>
            @if ($page->template->value === 'contact')
                <div class="grid gap-10 lg:grid-cols-3">
                    <div class="prose-dark lg:col-span-2">
                        {!! $page->bodyHtml() !!}
                    </div>
                    <x-theme::contact-details :contact="$settings['contact'] ?? []" :social="$settings['social'] ?? []"
                        class="self-start rounded-2xl bg-zinc-900/70 p-5 ring-1 ring-white/10 text-zinc-300 [&_h2]:font-display [&_h2]:uppercase [&_h2]:text-white [&_a]:text-[var(--color-accent)]" />
                </div>
            @else
                <div class="prose-dark">
                    {!! $page->bodyHtml() !!}
                </div>
            @endif

            <p class="mt-12 text-xs uppercase tracking-wider text-zinc-500">
                Last updated <time datetime="{{ $page->updated_at?->toIso8601String() }}">{{ $page->updated_at?->format('M j, Y') }}</time>
            </p>
        </div>
    </article>
@endsection
