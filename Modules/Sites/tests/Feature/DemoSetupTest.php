<?php

declare(strict_types=1);

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Modules\Admins\Enums\AdminRole;
use Modules\Articles\Models\Article;
use Modules\Core\Support\SiteMedia;
use Modules\Markets\MarketData\DemoMarketData;
use Modules\Markets\MarketData\MarketDataProvider;
use Modules\Markets\Models\MarketInstrument;
use Modules\Markets\Services\MarketService;
use Modules\Sites\Services\SiteSettingsService;

/** Phase 9: one command sets up the three demo sites, their content and a Super Admin. */
beforeEach(function () {
    Storage::fake(SiteMedia::diskName()); // demo cover images
    $this->withoutVite();
});

it('sets up the three demo sites with content and a super admin', function () {
    app()->instance(MarketDataProvider::class, new DemoMarketData); // whatever MARKETS_PROVIDER says

    $this->artisan('mediaverse:demo', ['--articles' => 3, '--traffic-days' => 0, '--password' => 'demo-pass-123'])
        ->expectsOutputToContain('Super Admin created: admin@mediaverse.localhost / demo-pass-123')
        ->assertSuccessful();

    expect(Tenant::query()->orderBy('id')->pluck('theme', 'id')->all())->toBe(['finance' => 'finance', 'gaming' => 'gaming', 'news' => 'news'])
        ->and(User::where('email', 'admin@mediaverse.localhost')->first()?->role)->toBe(AdminRole::SuperAdmin);

    foreach (Tenant::all() as $site) {
        $site->run(function () use ($site): void {
            expect(Article::live()->count())->toBe(3, "{$site->id} has its demo articles")
                ->and(app(SiteSettingsService::class)->get('branding.tagline'))->not->toBeEmpty();
        });
    }

    // Finance shows market prices (demo provider); the other sites do not.
    Tenant::find('finance')->run(fn () => expect(app(MarketService::class)->isEnabled())->toBeTrue()
        ->and(MarketInstrument::whereNotNull('price')->count())->toBe(count(MarketService::DEFAULTS)));
    Tenant::find('gaming')->run(fn () => expect(app(MarketService::class)->isEnabled())->toBeFalse());

    // Each site answers on its own domain with its own content.
    $this->get('http://gaming.mediaverse.localhost/')->assertOk()->assertSee('MediaVerse Gaming');
    $this->get('http://finance.mediaverse.localhost/feed')->assertOk();
    tenancy()->end();

    // Running it again keeps the sites and the admin as they are.
    $this->artisan('mediaverse:demo', ['--articles' => 3, '--traffic-days' => 0])
        ->expectsOutputToContain('already exists')
        ->assertSuccessful();

    expect(Tenant::count())->toBe(3)
        ->and(User::count())->toBe(1);
    Tenant::find('news')->run(fn () => expect(Article::count())->toBe(3));
});
