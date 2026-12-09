<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Article;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;
use Modules\Distribution\Contracts\PushSender;
use Modules\Distribution\Enums\Channel;
use Modules\Distribution\Enums\PostStatus;
use Modules\Distribution\Filament\Pages\DistributionSettings;
use Modules\Distribution\Filament\Resources\DistributionPosts\Pages\ListDistributionPosts;
use Modules\Distribution\Models\DistributionPost;
use Modules\Distribution\Models\PushSubscription;
use Modules\Distribution\Services\DistributionService;
use Modules\Distribution\Services\PushService;
use Modules\Sites\Repositories\Contracts\SiteSettingRepositoryInterface;

/** Phase 17 step 8: new live articles go to Telegram, Bluesky and Facebook; breaking ones also by web push. */

/** Records what would be pushed; endpoints containing "gone" are expired. */
class FakePushSender implements PushSender
{
    /** @var list<string> */
    public array $payloads = [];

    public function send(array $subscriptions, string $payload): array
    {
        $this->payloads[] = $payload;
        $expired = array_values(array_map(fn ($s) => $s->id, array_filter($subscriptions, fn ($s) => str_contains($s->endpoint, 'gone'))));
        $sent = array_values(array_diff(array_map(fn ($s) => $s->id, $subscriptions), $expired));

        return ['sent' => $sent, 'expired' => $expired, 'failed' => 0, 'error' => null];
    }
}

function distributedArticle(string $title, bool $breaking = false, ArticleStatus $status = ArticleStatus::Published): Article
{
    return app(ArticleService::class)->create([
        'title' => $title,
        'excerpt' => 'What happened, in one line.',
        'body' => '<p>Text.</p>',
        'status' => $status,
        'published_at' => $status === ArticleStatus::Published ? now()->subMinute() : null,
        'is_breaking' => $breaking,
        'category_id' => Category::query()->value('id'),
    ]);
}

function fakeChannels(): void
{
    Http::preventStrayRequests();
    Http::fake([
        'api.telegram.org/*/sendMessage' => Http::response(['ok' => true, 'result' => ['message_id' => 42, 'chat' => ['username' => 'financechannel']]]),
        'api.telegram.org/*/getChat' => Http::response(['ok' => true, 'result' => ['title' => 'Finance channel']]),
        'api.telegram.org/*/getMe' => Http::response(['ok' => true, 'result' => ['id' => 7, 'username' => 'mv_bot']]),
        'api.telegram.org/*/getChatMember' => Http::response(['ok' => true, 'result' => ['status' => 'administrator']]),
        'bsky.social/xrpc/com.atproto.server.createSession' => Http::response(['accessJwt' => 'jwt', 'did' => 'did:plc:finance', 'handle' => 'finance.bsky.social']),
        'bsky.social/xrpc/com.atproto.repo.createRecord' => Http::response(['uri' => 'at://did:plc:finance/app.bsky.feed.post/3kpost', 'cid' => 'c']),
        'graph.facebook.com/*' => Http::response(['id' => '111_222', 'name' => 'Finance page']),
    ]);
}

beforeEach(function () {
    $this->withoutVite();
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance', 'name' => 'Finance']);
    tenancy()->initialize($this->site);
    Category::firstOrCreate(['slug' => 'markets'], ['name' => 'Markets', 'is_active' => true]);

    config(['newsroom.telegram.token' => '123456:TEST-TOKEN']);
    $this->push = new FakePushSender();
    app()->instance(PushSender::class, $this->push);

    $this->distribution = app(DistributionService::class);
});

it('stores the passwords encrypted and keeps them when the field is left empty', function () {
    $this->distribution->saveSettings([
        'telegram_enabled' => true, 'telegram_channel' => 'https://t.me/financechannel',
        'bluesky_enabled' => true, 'bluesky_handle' => '@finance.bsky.social', 'bluesky_password' => 'abcd-efgh-ijkl-mnop',
        'facebook_enabled' => true, 'facebook_page_id' => '12345', 'facebook_token' => 'EAAB-page-token',
    ]);

    $stored = app(SiteSettingRepositoryInterface::class)->all()['distribution'];
    expect(json_encode($stored))->not->toContain('abcd-efgh-ijkl-mnop')->not->toContain('EAAB-page-token')
        ->and($stored['telegram_channel'])->toBe('@financechannel')
        ->and($stored['bluesky_handle'])->toBe('finance.bsky.social')
        ->and($this->distribution->formState()['bluesky_password'])->toBeNull();

    $this->distribution->saveSettings(['bluesky_password' => '', 'facebook_token' => null, 'telegram_channel' => '-1001234567890']);

    expect($this->distribution->settings())
        ->bluesky_password->toBe('abcd-efgh-ijkl-mnop')
        ->facebook_token->toBe('EAAB-page-token')
        ->telegram_channel->toBe('-1001234567890');
});

it('posts a new live article once to each channel that is on', function () {
    fakeChannels();
    $this->distribution->saveSettings([
        'template' => '{title} · {site}',
        'telegram_enabled' => true, 'telegram_channel' => '@financechannel',
        'bluesky_enabled' => true, 'bluesky_handle' => 'finance.bsky.social', 'bluesky_password' => 'app-password',
        'facebook_enabled' => true, 'facebook_page_id' => '12345', 'facebook_token' => 'page-token',
    ]);

    $article = distributedArticle('Bitcoin tops 100k');

    $posts = DistributionPost::query()->get()->keyBy(fn (DistributionPost $p) => $p->channel->value);
    expect($posts)->toHaveCount(3) // no web push: not breaking
        ->and($posts['telegram']->status)->toBe(PostStatus::Sent)
        ->and($posts['telegram']->external_url)->toBe('https://t.me/financechannel/42')
        ->and($posts['bluesky']->external_url)->toBe('https://bsky.app/profile/finance.bsky.social/post/3kpost')
        ->and($posts['facebook']->external_url)->toBe('https://www.facebook.com/111_222');

    Http::assertSent(fn ($request) => str_contains($request->url(), 'sendMessage')
        && $request['chat_id'] === '@financechannel'
        && str_contains($request['text'], 'Bitcoin tops 100k · Finance')
        && str_contains($request['text'], $this->site->url($article->url())));
    Http::assertSent(fn ($request) => str_contains($request->url(), 'createRecord')
        && $request['record']['embed']['external']['uri'] === $this->site->url($article->url())
        && $request['record']['text'] === 'Bitcoin tops 100k · Finance');
    Http::assertSent(fn ($request) => str_contains($request->url(), '12345/feed')
        && $request['link'] === $this->site->url($article->url())
        && $request['access_token'] === 'page-token');

    // Edited and saved again: nothing new is posted.
    app(ArticleService::class)->update($article->refresh(), ['title' => 'Bitcoin tops 100k again']);
    expect(DistributionPost::count())->toBe(3);
    Http::assertSentCount(4); // sendMessage, createSession, createRecord, feed
});

it('posts review-queue articles only when they are published, and respects "only breaking"', function () {
    fakeChannels();
    $this->distribution->saveSettings(['articles' => 'breaking', 'telegram_enabled' => true, 'telegram_channel' => '@financechannel']);

    distributedArticle('Routine market wrap');
    $pending = distributedArticle('Fed cuts rates', breaking: true, status: ArticleStatus::Pending);
    expect(DistributionPost::count())->toBe(0);

    app(ArticleService::class)->update($pending, ['status' => ArticleStatus::Published, 'published_at' => now()->subMinute()]);

    expect(DistributionPost::query()->pluck('channel')->all())->toBe([Channel::Telegram]);
});

it('keeps failures on the post and posts again from the list', function () {
    Http::preventStrayRequests();
    Http::fake(['api.telegram.org/*' => Http::sequence()
        ->push(['ok' => false, 'description' => 'Bad Request: chat not found'], 400)
        ->push(['ok' => true, 'result' => ['message_id' => 43, 'chat' => ['username' => 'financechannel']]])]);
    $this->distribution->saveSettings(['telegram_enabled' => true, 'telegram_channel' => '@financechannel']);

    // The save itself never fails.
    $article = distributedArticle('Gold slips');
    expect($article->exists)->toBeTrue();

    $post = DistributionPost::sole();
    expect($post->status)->toBe(PostStatus::Failed)
        ->and($post->error)->toContain('chat not found')
        ->and($post->error)->not->toContain('TEST-TOKEN');

    $this->actingAs(User::factory()->superAdmin()->create());
    $this->openSiteDashboard($this->site);

    Livewire::test(ListDistributionPosts::class)
        ->assertCanSeeTableRecords([$post])
        ->callTableAction('postAgain', $post);

    expect($post->refresh()->status)->toBe(PostStatus::Sent)
        ->and($post->attempts)->toBe(2);
});

it('sends breaking articles to subscribed browsers and drops expired ones', function () {
    config(['distribution.push.public_key' => 'public-key', 'distribution.push.private_key' => 'private-key']);
    $this->distribution->saveSettings(['push_enabled' => true]);

    $push = app(PushService::class);
    $push->subscribe(['endpoint' => 'https://fcm.googleapis.com/fcm/send/one', 'keys' => ['p256dh' => 'BKey1', 'auth' => 'auth1'], 'contentEncoding' => 'aes128gcm']);
    $push->subscribe(['endpoint' => 'https://updates.push.services.mozilla.com/gone', 'keys' => ['p256dh' => 'BKey2', 'auth' => 'auth2']]);
    // The same browser again only updates its keys.
    $push->subscribe(['endpoint' => 'https://fcm.googleapis.com/fcm/send/one', 'keys' => ['p256dh' => 'BKey3', 'auth' => 'auth3']]);
    expect(PushSubscription::count())->toBe(2);

    distributedArticle('Routine piece'); // not breaking: no alert
    expect($this->push->payloads)->toBe([]);

    $article = distributedArticle('Markets plunge at the open', breaking: true);

    $post = DistributionPost::query()->where('channel', Channel::Push)->sole();
    expect($post->status)->toBe(PostStatus::Sent)
        ->and($post->recipients)->toBe(1)
        ->and(json_decode($this->push->payloads[0], true))->toMatchArray(['title' => 'Markets plunge at the open', 'url' => $this->site->url($article->url())])
        ->and(PushSubscription::pluck('endpoint')->all())->toBe(['https://fcm.googleapis.com/fcm/send/one']);
});

it('serves the service worker and lets browsers subscribe from the site only', function () {
    config(['distribution.push.public_key' => 'public-key', 'distribution.push.private_key' => 'private-key']);
    $this->distribution->saveSettings(['push_enabled' => true]);
    tenancy()->end();

    $this->get('http://finance.mediaverse.localhost/sw.js')->assertOk()->assertHeader('Content-Type', 'application/javascript; charset=utf-8');
    $this->get('http://finance.mediaverse.localhost/')->assertOk()->assertSee('data-push-key="public-key"', false);

    $body = ['endpoint' => 'https://fcm.googleapis.com/fcm/send/abc', 'keys' => ['p256dh' => 'BKey', 'auth' => 'auth']];
    $this->postJson('http://finance.mediaverse.localhost/_mv/push/subscribe', $body)->assertForbidden(); // no Origin
    $this->postJson('http://finance.mediaverse.localhost/_mv/push/subscribe', $body, ['Origin' => 'https://evil.example'])->assertForbidden();
    $this->postJson('http://finance.mediaverse.localhost/_mv/push/subscribe', $body, ['Origin' => 'http://finance.mediaverse.localhost'])->assertCreated();
    tenancy()->end();
    $this->site->run(fn () => expect(PushSubscription::count())->toBe(1));

    $this->postJson('http://finance.mediaverse.localhost/_mv/push/unsubscribe', ['endpoint' => $body['endpoint']], ['Origin' => 'http://finance.mediaverse.localhost'])->assertOk();
    tenancy()->end();
    $this->site->run(fn () => expect(PushSubscription::count())->toBe(0));
});

it('checks credentials from the settings page without posting', function () {
    fakeChannels();
    $this->actingAs(User::factory()->superAdmin()->create());
    $this->openSiteDashboard($this->site);

    Livewire::test(DistributionSettings::class)
        ->set('data.distribution.telegram_enabled', true)
        ->set('data.distribution.telegram_channel', '@financechannel')
        ->set('data.distribution.bluesky_handle', 'finance.bsky.social')
        ->set('data.distribution.bluesky_password', 'app-password')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('data.distribution.bluesky_password', null);

    expect($this->distribution->check(Channel::Telegram))->toContain('Finance channel')
        ->and($this->distribution->check(Channel::Bluesky))->toContain('@finance.bsky.social');

    Http::assertNotSent(fn ($request) => str_contains($request->url(), 'sendMessage') || str_contains($request->url(), 'createRecord'));
});
