@php($siteName = $site->name ?? config('app.name'))
@php($socialLabels = ['x' => 'X', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'telegram' => 'Telegram', 'whatsapp' => 'WhatsApp'])
<footer class="mt-12 border-t border-gray-200 bg-gray-50 text-sm">
    <div class="mx-auto max-w-6xl px-4 py-8 grid gap-8 md:grid-cols-3">
        <div>
            <p class="text-lg font-bold">{{ $siteName }}</p>
            @if (! empty($settings['branding']['tagline']))
                <p class="mt-1 text-gray-500">{{ $settings['branding']['tagline'] }}</p>
            @endif
            @if (! empty($settings['layout']['footer_about']))
                <p class="mt-3 text-gray-500">{{ $settings['layout']['footer_about'] }}</p>
            @endif
            @if (! empty($settings['contact']['email']))
                <p class="mt-3"><a href="mailto:{{ $settings['contact']['email'] }}" class="hover:underline">{{ $settings['contact']['email'] }}</a></p>
            @endif
        </div>

        @if (! empty($footerMenu))
            <nav aria-label="Footer">
                <p class="font-semibold mb-2">Explore</p>
                <ul class="grid grid-cols-2 gap-1">
                    @foreach ($footerMenu as $link)
                        <li><a href="{{ $link->url }}" @if ($link->newTab) target="_blank" rel="noopener" @endif class="hover:underline">{{ $link->label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if (! empty(array_filter($settings['social'] ?? [])))
            <div>
                <p class="font-semibold mb-2">Follow us</p>
                <ul class="flex flex-wrap gap-3">
                    @foreach (array_filter($settings['social']) as $network => $url)
                        <li><a href="{{ $url }}" rel="noopener" target="_blank" class="hover:underline">{{ $socialLabels[$network] ?? ucfirst($network) }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
    <div class="mx-auto max-w-6xl px-4 pb-8">
        <x-theme::newsletter-box id="footer-newsletter-email" />
        <x-theme::push-button class="mt-4" />
    </div>
    <div class="border-t border-gray-200">
        <p class="mx-auto max-w-6xl px-4 py-4 text-gray-500">{{ $copyright ?? '' }}</p>
    </div>
</footer>
