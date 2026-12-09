{{-- Google result preview + SEO checklist. Data comes from Modules\Seo\Filament\SeoFields. --}}
@php
    $score = $analysis['score'];
    $scoreColor = $score >= 80 ? '#16a34a' : ($score >= 50 ? '#d97706' : '#dc2626');
    $icons = ['good' => ['●', '#16a34a'], 'warn' => ['●', '#d97706'], 'bad' => ['●', '#dc2626']];
@endphp

<div style="display: grid; gap: 1rem;">
    <div style="border: 1px solid rgb(0 0 0 / 0.1); border-radius: 0.75rem; padding: 1rem; background: #fff; font-family: Arial, sans-serif;">
        <div style="font-size: 0.75rem; color: #6b7280; margin-bottom: 0.5rem;">{{ __('seo.preview.google') }}</div>
        <div style="font-size: 0.875rem; color: #202124; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
            {{ str_replace('/', ' › ', rtrim($url, '/')) }}
        </div>
        <div style="font-size: 1.25rem; line-height: 1.3; color: #1a0dab; margin: 0.25rem 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
            {{ \Illuminate\Support\Str::limit($title ?: __('seo.preview.untitled'), 65) }}
        </div>
        <div style="font-size: 0.875rem; line-height: 1.5; color: #4d5156;">
            {{ $description ?: __('seo.preview.no_description') }}
        </div>
    </div>

    <details style="border: 1px solid rgb(0 0 0 / 0.1); border-radius: 0.75rem; padding: 0.75rem 1rem;">
        <summary style="cursor: pointer; display: flex; align-items: center; gap: 0.75rem; font-weight: 600;">
            <span style="display: inline-flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; border-radius: 9999px; color: #fff; background: {{ $scoreColor }};">
                {{ $score }}
            </span>
            {{ trans_choice('seo.preview.to_improve', $n = collect($analysis['checks'])->where('status', '!=', 'good')->count(), ['count' => $n]) }}
        </summary>

        <ul style="margin-top: 0.75rem; display: grid; gap: 0.375rem; font-size: 0.875rem;">
            @foreach (collect($analysis['checks'])->sortBy(fn ($c) => ['bad' => 0, 'warn' => 1, 'good' => 2][$c['status']]) as $check)
                <li style="display: flex; gap: 0.5rem;">
                    <span style="color: {{ $icons[$check['status']][1] }};">{{ $icons[$check['status']][0] }}</span>
                    <span>{{ $check['label'] }}</span>
                </li>
            @endforeach
        </ul>
    </details>
</div>
