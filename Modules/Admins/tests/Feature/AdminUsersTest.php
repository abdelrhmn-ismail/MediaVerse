<?php

use App\Models\User;
use Livewire\Livewire;
use Modules\Admins\Enums\AdminRole;
use Modules\Admins\Filament\Resources\AdminUsers\Pages\CreateAdminUser;
use Modules\Admins\Filament\Resources\AdminUsers\Pages\EditAdminUser;
use Modules\Admins\Filament\Resources\AdminUsers\Pages\ListAdminUsers;
use Modules\Admins\Services\AdminUserService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

it('shows the login page on the admin domain', function () {
    $this->get('http://admin.mediaverse.localhost/admin/login')->assertOk();
});

it('redirects guests to the login page', function () {
    $this->get('http://admin.mediaverse.localhost/admin')->assertRedirect();
});

it('lets a super admin manage admin users', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(CreateAdminUser::class)
        ->fillForm([
            'name' => 'Sara Editor',
            'email' => 'sara@example.com',
            'role' => AdminRole::Editor->value,
            'password' => 'secret-pass',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $sara = User::where('email', 'sara@example.com')->first();

    expect($sara->role)->toBe(AdminRole::Editor)
        ->and(Hash::check('secret-pass', $sara->password))->toBeTrue();

    Livewire::test(ListAdminUsers::class)->assertCanSeeTableRecords([$sara]);
});

it('keeps the password when it is left empty on edit', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $editor = User::factory()->create(['password' => 'original-pass']);

    Livewire::test(EditAdminUser::class, ['record' => $editor->getKey()])
        ->fillForm(['name' => 'Renamed', 'password' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    $editor->refresh();

    expect($editor->name)->toBe('Renamed')
        ->and(Hash::check('original-pass', $editor->password))->toBeTrue();
});

it('hides admin users from editors', function () {
    $this->actingAs(User::factory()->create());

    $this->get('http://admin.mediaverse.localhost/admin/admin-users')->assertForbidden();
});

it('never deletes your own account or the last super admin', function () {
    $service = app(AdminUserService::class);
    $me = User::factory()->superAdmin()->create();

    expect($service->canDelete($me, $me))->toBeFalse()
        ->and($service->canDelete($me, null))->toBeFalse();

    expect(fn () => $service->update($me, ['role' => AdminRole::Editor]))
        ->toThrow(ValidationException::class);

    $other = User::factory()->superAdmin()->create();

    expect($service->canDelete($other, $me))->toBeTrue();
});

it('creates a super admin from the command line', function () {
    $this->artisan('mediaverse:admin', [
        '--name' => 'Owner',
        '--email' => 'owner@example.com',
        '--password' => 'secret-pass',
    ])->assertSuccessful();

    expect(User::where('email', 'owner@example.com')->first()->isSuperAdmin())->toBeTrue();

    $this->artisan('mediaverse:admin', [
        '--name' => 'Owner',
        '--email' => 'owner@example.com',
        '--password' => 'short',
    ])->assertFailed();
});
