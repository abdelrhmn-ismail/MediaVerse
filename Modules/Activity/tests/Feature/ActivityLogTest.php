<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Activity\Enums\ActivityAction;
use Modules\Activity\Models\ActivityLog;
use Modules\Articles\Enums\ArticleStatus;
use Modules\Articles\Models\Category;
use Modules\Articles\Services\ArticleService;
use Modules\Core\Enums\SiteNiche;

beforeEach(function () {
    $this->admin = User::factory()->superAdmin()->create(['name' => 'Nora Admin']);
    $this->site = $this->createSite('finance', ['niche' => SiteNiche::Business]);
});

it('logs admin changes with the changed fields', function () {
    $this->actingAs($this->admin);
    tenancy()->initialize($this->site);
    $articles = app(ArticleService::class);

    $article = $articles->create([
        'title' => 'Gold hits a record',
        'body' => '<p>Text</p>',
        'category_id' => Category::where('slug', 'gold')->value('id'),
        'status' => ArticleStatus::Draft,
    ], $this->admin->id);

    $articles->update($article, ['excerpt' => 'Short summary'], $this->admin->id);
    $articles->publish($article, $this->admin->id);

    $log = ActivityLog::orderBy('id')->get();

    expect($log->pluck('action')->all())->toBe([ActivityAction::Created, ActivityAction::Updated, ActivityAction::Published])
        ->and($log[0]->admin_name)->toBe('Nora Admin')
        ->and($log[0]->subject_label)->toBe('Gold hits a record')
        ->and($log[1]->changes)->toHaveKey('excerpt')
        ->and($log[1]->changes['excerpt']['new'])->toBe('Short summary')
        ->and($log[1]->changes)->not->toHaveKey('updated_at')
        ->and($log[2]->changes['status'])->toEqual(['old' => 'draft', 'new' => 'published']);
});

it('does not log changes made without an admin (commands, jobs)', function () {
    tenancy()->initialize($this->site);

    app(ArticleService::class)->create([
        'title' => 'Scheduled by a job',
        'body' => '<p>Text</p>',
        'category_id' => Category::where('slug', 'gold')->value('id'),
        'status' => ArticleStatus::Draft,
    ]);

    expect(ActivityLog::count())->toBe(0);
});

it('shows the activity log and the platform health pages', function () {
    $this->actingAs($this->admin);

    $this->get('http://admin.mediaverse.localhost/admin/platform-health')
        ->assertOk()
        ->assertSee('Platform health')
        ->assertSee(config('tenancy.database.prefix').'finance');

    $this->get('http://admin.mediaverse.localhost/admin/activity-log')->assertForbidden();

    $this->get('http://admin.mediaverse.localhost/admin/switch-site/finance')->assertRedirect();
    $this->get('http://admin.mediaverse.localhost/admin/activity-log')->assertOk()->assertSee('Activity log');
});

it('keeps platform health for super admins only', function () {
    $editor = User::factory()->create();
    $this->actingAs($editor);

    $this->get('http://admin.mediaverse.localhost/admin/platform-health')->assertForbidden();
});
