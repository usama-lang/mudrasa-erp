<?php

declare(strict_types=1);

use App\Enums\Hooks\AdminFilterHook;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Facades\Hook;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    foreach (['dashboard.view', 'user.view', 'role.view'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['group_name' => explode('.', $name)[0]]);
    }

    Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web'])->syncPermissions(['dashboard.view', 'user.view', 'role.view']);
    Role::firstOrCreate(['name' => 'clerk', 'guard_name' => 'web'])->syncPermissions(['user.view']);

    $this->clerk = User::factory()->create();
    $this->clerk->assignRole('clerk');
});

test('staff without dashboard permission land on the tile home instead of a 403', function () {
    $this->actingAs($this->clerk)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewIs('backend.pages.dashboard.home');
});

test('tiles only show sections the user may open', function () {
    $response = $this->actingAs($this->clerk)->get(route('admin.home'))->assertOk();

    $tiles = collect($response->viewData('sections'))->pluck('tiles')->flatten(1);

    expect($tiles->pluck('url'))->toContain(route('admin.users.index'))
        ->not->toContain(route('admin.roles.index'));
});

test('superadmin keeps the full dashboard and can still open the tile home', function () {
    $superadmin = User::factory()->create();
    $superadmin->assignRole('Superadmin');

    $this->actingAs($superadmin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewIs('backend.pages.dashboard.index');

    $this->actingAs($superadmin)->get(route('admin.home'))
        ->assertOk()
        ->assertViewIs('backend.pages.dashboard.home');
});

test('stat cards come from the admin home stats hook', function () {
    Hook::addFilter(AdminFilterHook::ADMIN_HOME_STATS, function (array $cards) {
        $cards[] = ['label' => 'Test card', 'value' => '42', 'icon' => 'lucide:star'];
        $cards[] = ['broken' => true];

        return $cards;
    });

    $response = $this->actingAs($this->clerk)->get(route('admin.home'))->assertOk();

    $response->assertSee('Test card')->assertSee('42');
    expect($response->viewData('stats'))->toHaveCount(1);
});

test('guests are sent to login', function () {
    $this->get(route('admin.home'))->assertRedirect();
});
