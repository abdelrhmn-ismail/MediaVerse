<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Modules\Core\Enums\SiteNiche;
use Modules\Newsletter\Enums\SubscriberStatus;
use Modules\Newsletter\Filament\Resources\Subscribers\Pages\ListSubscribers;
use Modules\Newsletter\Models\Subscriber;
use Modules\Newsletter\Services\NewsletterService;

/** Phase 10: newsletter sign-ups per site, unsubscribe link, admin list and CSV export. */
beforeEach(function () {
    $this->withoutVite();
    $this->finance = $this->createSite('finance', ['niche' => SiteNiche::Business, 'theme' => 'finance']);
    $this->gaming = $this->createSite('gaming', ['niche' => SiteNiche::Gaming, 'theme' => 'gaming']);
});

it('signs readers up from the site, once per email and per site', function () {
    $this->get('http://finance.mediaverse.localhost/')->assertOk()->assertSee('name="website"', false)->assertSee('/newsletter', false);

    $this->from('http://finance.mediaverse.localhost/crypto')
        ->post('http://finance.mediaverse.localhost/newsletter', ['email' => ' Reader@Example.com '])
        ->assertRedirect('http://finance.mediaverse.localhost/newsletter');
    $this->get('http://finance.mediaverse.localhost/newsletter')->assertSee("You're signed up", false);
    tenancy()->end();

    // Same address again: still one subscriber.
    $this->post('http://finance.mediaverse.localhost/newsletter', ['email' => 'reader@example.com'])->assertRedirect();
    // Invalid address: back to the page with the error, nothing stored.
    $this->post('http://finance.mediaverse.localhost/newsletter', ['email' => 'not-an-email'])->assertSessionHasErrors('email');
    // Honeypot filled: looks like success, nothing stored.
    $this->post('http://finance.mediaverse.localhost/newsletter', ['email' => 'bot@example.com', 'website' => 'http://spam.example'])->assertRedirect();
    tenancy()->end();

    $this->finance->run(function () {
        expect(Subscriber::pluck('email')->all())->toBe(['reader@example.com'])
            ->and(Subscriber::first()->source)->toBe('/crypto')
            ->and(Subscriber::first()->status)->toBe(SubscriberStatus::Subscribed);
    });

    // Each site has its own list.
    $this->gaming->run(fn () => expect(Subscriber::count())->toBe(0));
});

it('unsubscribes with the link and signs up again later', function () {
    $subscriber = $this->finance->run(fn () => app(NewsletterService::class)->subscribe('reader@example.com'));
    $link = $this->finance->run(fn () => app(NewsletterService::class)->unsubscribeUrl($subscriber));

    expect($link)->toBe($this->finance->url('/newsletter/unsubscribe/'.$subscriber->token)); // APP_URL scheme and port

    // Opening the link only asks; the POST unsubscribes (mail scanners open links too).
    $this->get($link)->assertOk()->assertSee('Yes, unsubscribe me')->assertSee('noindex', false);
    tenancy()->end();
    $this->finance->run(fn () => expect(Subscriber::first()->isSubscribed())->toBeTrue());

    $this->post($link)->assertRedirect($this->finance->url('/newsletter'));
    tenancy()->end();
    $this->finance->run(fn () => expect(Subscriber::first()->status)->toBe(SubscriberStatus::Unsubscribed));

    $this->get('http://finance.mediaverse.localhost/newsletter/unsubscribe/'.str_repeat('x', 48))->assertOk()->assertSee('Link not valid');
    tenancy()->end();

    // Signing up again resubscribes the same row.
    $this->finance->run(function () {
        app(NewsletterService::class)->subscribe('READER@example.com');
        expect(Subscriber::count())->toBe(1)
            ->and(Subscriber::first()->isSubscribed())->toBeTrue()
            ->and(Subscriber::first()->unsubscribed_at)->toBeNull();
    });
});

it('lists, adds and exports subscribers in the admin for the selected site', function () {
    $this->finance->run(function () {
        $newsletter = app(NewsletterService::class);
        $newsletter->subscribe('one@example.com', '/');
        $newsletter->unsubscribe($newsletter->subscribe('two@example.com'));
    });

    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get('http://admin.mediaverse.localhost/admin/subscribers')->assertForbidden(); // no site selected yet
    $this->get('http://admin.mediaverse.localhost/admin/switch-site/finance')->assertRedirect();
    $this->get('http://admin.mediaverse.localhost/admin/subscribers')->assertOk()->assertSee('one@example.com');

    tenancy()->initialize($this->finance);

    Livewire::test(ListSubscribers::class)
        ->assertCanSeeTableRecords(Subscriber::where('email', 'one@example.com')->get())
        ->assertCanNotSeeTableRecords(Subscriber::where('email', 'two@example.com')->get())
        ->callAction('add', ['email' => 'Three@Example.com'])
        ->assertHasNoActionErrors();

    expect(Subscriber::where('email', 'three@example.com')->value('source'))->toBe('admin');

    $csv = TestResponse::fromBaseResponse(app(NewsletterService::class)->csv())->streamedContent();
    expect($csv)->toContain('one@example.com')->toContain('three@example.com')->not->toContain('two@example.com')
        ->toContain($this->finance->url('/newsletter/unsubscribe/'))
        ->and(TestResponse::fromBaseResponse(app(NewsletterService::class)->csv(all: true))->streamedContent())->toContain('two@example.com');
});
