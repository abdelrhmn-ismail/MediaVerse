@php($socialLabels = ['x' => 'X', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'telegram' => 'Telegram', 'whatsapp' => 'WhatsApp'])
<footer class="mt-16 bg-[var(--ink)] text-[#e7e2d6]">
    <div class="mx-auto max-w-7xl px-4 py-10">
        <p class="masthead-title masthead-title--small text-center text-white">{{ $site->name ?? config('app.name') }}</p>
        @if (! empty($settings['layout']['footer_about']))
            <p class="mx-auto mt-3 max-w-2xl text-center ui text-sm text-[#cfc8b8]">{{ $settings['layout']['footer_about'] }}</p>
        @endif

        @if (! empty($footerMenu))
            <nav aria-label="Footer" class="mt-6 border-y border-white/20 py-4">
                <ul class="flex flex-wrap justify-center gap-x-6 gap-y-2 ui text-sm uppercase tracking-wider">
                    @foreach ($footerMenu as $link)
                        <li><a href="{{ $link->url }}" @if ($link->newTab) target="_blank" rel="noopener" @endif class="hover:text-white">{{ $link->label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <x-theme::newsletter-box tone="dark" id="footer-newsletter-email" title="The morning briefing" text="The day's essential stories, in your inbox before breakfast." class="mx-auto mt-8 max-w-md text-center ui [&_form]:mx-auto" />
        <div class="mt-4 text-center ui"><x-theme::push-button tone="dark" /></div>

        <div class="mt-6 flex flex-col sm:flex-row items-center justify-between gap-4 ui text-sm">
            <p>{{ $copyright ?? '' }}</p>
            <ul class="flex flex-wrap gap-4">
                @if (! empty($settings['contact']['email']))
                    <li><a href="mailto:{{ $settings['contact']['email'] }}" class="hover:text-white">Contact</a></li>
                @endif
                @foreach (array_filter($settings['social'] ?? []) as $network => $url)
                    <li><a href="{{ $url }}" rel="noopener" target="_blank" class="hover:text-white">{{ $socialLabels[$network] ?? ucfirst($network) }}</a></li>
                @endforeach
            </ul>
        </div>
    </div>
</footer>
