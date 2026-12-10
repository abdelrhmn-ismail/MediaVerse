<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsroom\Enums\SourceType;
use Modules\Newsroom\Models\Source;
use Modules\Newsroom\Services\SourceService;

/** Phase 15 step 10: the news sources screen (feeds checked before they are saved). No real requests. */

beforeEach(function () {
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
});

it('adds a feed after reading it once, named after its domain when no name is given', function () {
    Http::fake(['feeds.example.test/*' => Http::response('<rss><channel><item><title>A</title><link>https://example.test/a</link></item></channel></rss>')]);

    $source = app(SourceService::class)->create(['url' => 'https://feeds.example.test/rss', 'name' => '']);

    expect($source->type)->toBe(SourceType::Rss)
        ->and($source->name)->toBe('feeds.example.test')
        ->and($source->is_active)->toBeTrue()
        ->and(app(SourceService::class)->check($source))->toBe(1);
});

// The answers are built inside the test: Http::response() needs the app, which is not up when datasets are read.
it('refuses an address that is not a working feed', function (string $url, string $body, int $status) {
    Http::fake(['bad.example.test/*' => Http::response($body, $status)]);

    app(SourceService::class)->create(['url' => $url]);
})->with([
    'not a url' => ['example', '', 200],
    'error' => ['https://bad.example.test/rss', '', 404],
    'no items' => ['https://bad.example.test/rss', '<html><body>Hello</body></html>', 200],
])->throws(ValidationException::class);

it('keeps the error on the source when a check fails, and turns feeds off and on', function () {
    $source = Source::create(['name' => 'Old', 'type' => SourceType::Rss, 'url' => 'https://gone.example.test/rss', 'is_active' => true]);
    Http::fake(['gone.example.test/*' => Http::response('', 500)]);

    expect(fn () => app(SourceService::class)->check($source))->toThrow(ValidationException::class)
        ->and($source->refresh()->last_error)->toContain('500');

    app(SourceService::class)->setActive($source, false);
    expect($source->refresh()->is_active)->toBeFalse();
});
