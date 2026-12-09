@php($siteName = $site->name ?? config('app.name'))
@php($socialLabels = ['x' => 'X', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'telegram' => 'Telegram', 'whatsapp' => 'WhatsApp'])
<footer class="mt-16 bg-gray-950 text-gray-300 text-sm">
    <div class="mx-auto max-w-7xl px-4 py-10 grid gap-10 md:grid-cols-4">
        <div>
            <p class="font-serif text-2xl font-bold text-white">{{ $siteName }}</p>
            @if (! empty($settings['branding']['tagline']))
                <p class="mt-2 text-gray-400">{{ $settings['branding']['tagline'] }}</p>
            @endif
            @if (! empty($settings['layout']['footer_about']))
                <p class="mt-3 text-gray-400">{{ $settings['layout']['footer_about'] }}</p>
            @endif
            @if (! empty($settings['contact']['email']))
                <p class="mt-4"><a href="mailto:{{ $settings['contact']['email'] }}" class="hover:text-white">{{ $settings['contact']['email'] }}</a></p>
            @endif
        </div>

        @if (! empty($footerMenu))
            <nav aria-label="Footer" class="md:col-span-2">
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Explore</p>
                <ul class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-x-4 gap-y-2">
                    @foreach ($footerMenu as $link)
                        <li><a href="{{ $link->url }}" @if ($link->newTab) target="_blank" rel="noopener" @endif class="hover:text-white">{{ $link->label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if (! empty(array_filter($settings['social'] ?? [])))
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Follow</p>
                <ul class="mt-3 space-y-2">
                    @foreach (array_filter($settings['social']) as $network => $url)
                        <li><a href="{{ $url }}" rel="noopener" target="_blank" class="hover:text-white">{{ $socialLabels[$network] ?? ucfirst($network) }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
    <div class="mx-auto max-w-7xl px-4 pb-10">
        <x-theme::newsletter-box tone="dark" id="footer-newsletter-email" title="Markets newsletter" text="The day's market moves and the stories behind them, every weekday morning." />
        <x-theme::push-button tone="dark" class="mt-4" />
    </div>
    <div class="border-t border-white/10">
        <div class="mx-auto max-w-7xl px-4 py-4 flex flex-col sm:flex-row gap-2 justify-between text-xs text-gray-500">
            <p>{{ $copyright ?? '' }}</p>
            <p>Market data shown is for illustration only and may be delayed.</p>
        </div>
    </div>
</footer>
