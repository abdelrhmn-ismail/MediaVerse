<footer class="mt-16 border-t border-white/10 bg-black text-sm">
    <div class="mx-auto max-w-7xl px-4 py-10 grid gap-8 md:grid-cols-3">
        <div>
            <p class="font-display text-2xl uppercase tracking-wider">{{ $site->name ?? config('app.name') }}</p>
            @if (! empty($settings['branding']['tagline']))
                <p class="mt-1 text-zinc-500">{{ $settings['branding']['tagline'] }}</p>
            @endif
            @if (! empty($settings['layout']['footer_about']))
                <p class="mt-3 text-zinc-500">{{ $settings['layout']['footer_about'] }}</p>
            @endif
            @if (! empty($settings['contact']['email']))
                <p class="mt-3"><a href="mailto:{{ $settings['contact']['email'] }}" class="text-[var(--color-accent)] hover:underline">{{ $settings['contact']['email'] }}</a></p>
            @endif
        </div>

        @if (! empty($footerMenu))
            <nav aria-label="Footer">
                <p class="font-semibold uppercase tracking-wide text-zinc-400 mb-3">Explore</p>
                <ul class="grid grid-cols-2 gap-2">
                    @foreach ($footerMenu as $link)
                        <li><a href="{{ $link->url }}" @if ($link->newTab) target="_blank" rel="noopener" @endif class="text-zinc-300 hover:text-white">{{ $link->label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if (! empty(array_filter($settings['social'] ?? [])))
            <div>
                <p class="font-semibold uppercase tracking-wide text-zinc-400 mb-3">Follow us</p>
                <ul class="flex flex-wrap gap-2">
                    @foreach (array_filter($settings['social']) as $network => $url)
                        <li><a href="{{ $url }}" rel="noopener" target="_blank" class="inline-block rounded-full border border-white/10 px-3 py-1 text-zinc-300 hover:border-[var(--color-primary)] hover:text-white">{{ $network === 'x' ? 'X' : ucfirst($network) }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
    <div class="mx-auto max-w-7xl px-4 pb-10">
        <x-theme::newsletter-box tone="dark" id="footer-newsletter-email" title="Level up your inbox" text="New releases, reviews and esports results once a week." />
        <x-theme::push-button tone="dark" class="mt-4" />
    </div>
    <div class="border-t border-white/10">
        <p class="mx-auto max-w-7xl px-4 py-4 text-zinc-600">{{ $copyright ?? '' }}</p>
    </div>
</footer>
