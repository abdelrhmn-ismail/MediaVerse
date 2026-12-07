{{-- The site's contact details (Settings › Contact and Social), for pages with the "contact" template. --}}
@props(['contact' => [], 'social' => [], 'title' => 'Get in touch'])

@php($socialLabels = ['x' => 'X', 'facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'telegram' => 'Telegram', 'whatsapp' => 'WhatsApp'])

<aside aria-labelledby="contact-details-title" {{ $attributes->merge(['class' => 'text-sm']) }}>
    <h2 id="contact-details-title" class="text-lg font-bold">{{ $title }}</h2>

    @if (empty(array_filter($contact)) && empty(array_filter($social)))
        <p class="mt-3 opacity-70">Contact details will be added soon.</p>
    @endif

    <dl class="mt-4 space-y-3">
        @if (! empty($contact['email']))
            <div>
                <dt class="font-semibold">Email</dt>
                <dd><a href="mailto:{{ $contact['email'] }}" class="underline underline-offset-2">{{ $contact['email'] }}</a></dd>
            </div>
        @endif
        @if (! empty($contact['advertising_email']))
            <div>
                <dt class="font-semibold">Advertising</dt>
                <dd><a href="mailto:{{ $contact['advertising_email'] }}" class="underline underline-offset-2">{{ $contact['advertising_email'] }}</a></dd>
            </div>
        @endif
        @if (! empty($contact['phone']))
            <div>
                <dt class="font-semibold">Phone</dt>
                <dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}" class="underline underline-offset-2">{{ $contact['phone'] }}</a></dd>
            </div>
        @endif
        @if (! empty($contact['address']))
            <div>
                <dt class="font-semibold">Address</dt>
                <dd><address class="not-italic">{!! nl2br(e($contact['address'])) !!}</address></dd>
            </div>
        @endif
    </dl>

    @if (! empty(array_filter($social)))
        <p class="mt-5 font-semibold">Follow us</p>
        <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1">
            @foreach (array_filter($social) as $network => $url)
                <li><a href="{{ $url }}" rel="noopener" target="_blank" class="underline underline-offset-2">{{ $socialLabels[$network] ?? ucfirst($network) }}</a></li>
            @endforeach
        </ul>
    @endif
</aside>
