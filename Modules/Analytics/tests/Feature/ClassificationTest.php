<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Analytics\Data\PageViewData;
use Modules\Analytics\Enums\SourceType;
use Modules\Analytics\Services\DeviceDetectionService;
use Modules\Analytics\Services\TrafficSourceClassifier;

function classifyVisit(?string $referrer, string $query = ''): array
{
    $data = new PageViewData(
        uuid: 'x',
        url: 'http://finance.mediaverse.localhost/crypto'.($query !== '' ? '?'.$query : ''),
        path: '/crypto',
        referrer: $referrer,
        userAgent: 'Mozilla/5.0',
        ip: null,
        language: null,
        visitorCookie: null,
        headers: [],
        siteHosts: ['finance.mediaverse.localhost'],
        occurredAt: CarbonImmutable::now(),
    );

    return app(TrafficSourceClassifier::class)->classify($data);
}

it('classifies search engines with their name', function () {
    $result = classifyVisit('https://www.google.com/search?q=bitcoin+price');

    expect($result['source_type'])->toBe(SourceType::Search)
        ->and($result['search_engine'])->toBe('Google')
        ->and($result['referrer_host'])->toBe('google.com');
});

it('classifies social networks', function (string $referrer) {
    $result = classifyVisit($referrer);

    expect($result['source_type'])->toBe(SourceType::Social)
        ->and($result['social_network'])->not->toBeNull();
})->with(['https://t.co/abc123', 'https://www.facebook.com/', 'https://l.facebook.com/l.php?u=x']);

it('classifies other websites as referral', function () {
    expect(classifyVisit('https://some-blog.example/post')['source_type'])->toBe(SourceType::Referral);
});

it('classifies email by utm medium', function () {
    $result = classifyVisit(null, 'utm_source=newsletter&utm_medium=email&utm_campaign=weekly');

    expect($result['source_type'])->toBe(SourceType::Email)
        ->and($result['utm_campaign'])->toBe('weekly');
});

it('classifies utm campaigns and ad click ids as campaign', function () {
    expect(classifyVisit('https://www.google.com/', 'utm_source=x&utm_campaign=launch')['source_type'])->toBe(SourceType::Campaign);

    $click = classifyVisit(null, 'gclid=abc');
    expect($click['source_type'])->toBe(SourceType::Campaign)
        ->and($click['click_id_network'])->toBe('Google Ads');
});

it('treats internal and missing referrers as direct', function () {
    $internal = classifyVisit('http://finance.mediaverse.localhost/markets');

    expect($internal['source_type'])->toBe(SourceType::Direct)
        ->and($internal['is_internal'])->toBeTrue()
        ->and($internal['referrer_host'])->toBeNull()
        ->and(classifyVisit(null)['source_type'])->toBe(SourceType::Direct);
});

it('detects devices, systems, browsers and bots', function () {
    $devices = app(DeviceDetectionService::class);

    $iphone = $devices->detect('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1', []);
    expect($iphone['is_bot'])->toBeFalse()
        ->and($iphone['device_type'])->toBe('smartphone')
        ->and($iphone['os_name'])->toBe('iOS')
        ->and($iphone['browser_name'])->toBe('Mobile Safari');

    $desktop = $devices->detect('Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', []);
    expect($desktop['device_type'])->toBe('desktop')
        ->and($desktop['os_name'])->toBe('Windows')
        ->and($desktop['browser_name'])->toBe('Chrome');

    $bot = $devices->detect('Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', []);
    expect($bot['is_bot'])->toBeTrue()
        ->and($bot['bot_name'])->toBe('Googlebot');
});
