<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    foreach (['user.view', 'user.create', 'user.edit', 'dashboard.view'] as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web'])->syncPermissions(['user.view', 'user.create', 'user.edit', 'dashboard.view']);
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');

    $this->staff = User::factory()->create(['email' => 'staff@example.com', 'password' => bcrypt('12345678')]);
    $this->staff->assignRole('staff');
});

function userPayload(User $user, array $overrides = []): array
{
    return array_merge([
        'first_name' => $user->first_name,
        'last_name' => $user->last_name ?: 'X',
        'email' => $user->email,
        'username' => $user->username,
        'roles' => ['staff'],
    ], $overrides);
}

test('new and existing users are active by default', function () {
    expect($this->staff->fresh()->is_active)->toBeTrue();
});

test('an admin can deactivate and reactivate a user', function () {
    $this->actingAs($this->admin)->put(route('admin.users.update', $this->staff->id), userPayload($this->staff, ['is_active' => 0]))
        ->assertRedirect();
    expect($this->staff->fresh()->is_active)->toBeFalse();

    $this->actingAs($this->admin)->put(route('admin.users.update', $this->staff->id), userPayload($this->staff, ['is_active' => 1]))
        ->assertRedirect();
    expect($this->staff->fresh()->is_active)->toBeTrue();
});

test('an admin cannot deactivate their own account', function () {
    $this->actingAs($this->admin)
        ->from(route('admin.users.edit', $this->admin->id))
        ->put(route('admin.users.update', $this->admin->id), userPayload($this->admin, ['roles' => ['Admin'], 'is_active' => 0]))
        ->assertSessionHasErrors('is_active');

    expect($this->admin->fresh()->is_active)->toBeTrue();
});

test('an inactive user cannot sign in', function () {
    $this->staff->update(['is_active' => false]);

    $this->post(route('login'), ['email' => 'staff@example.com', 'password' => '12345678'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('a user deactivated while signed in is signed out on the next page', function () {
    $this->actingAs($this->staff);
    $this->staff->update(['is_active' => false]);

    $this->get(route('admin.home'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('the user form shows the status switch for other users only', function () {
    $this->actingAs($this->admin)->get(route('admin.users.edit', $this->staff->id))->assertOk()->assertSee('name="is_active"', false);
    $this->actingAs($this->admin)->get(route('admin.users.edit', $this->admin->id))->assertOk()->assertDontSee('name="is_active"', false);
});
