<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\LanguageService;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);
    config(['app.locale' => 'ur']);

    foreach (['dashboard.view', 'media.view', 'post.view', 'user.view', 'role.view'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['group_name' => explode('.', $name)[0]]);
    }

    $perms = ['dashboard.view', 'media.view', 'post.view', 'user.view', 'role.view'];
    Role::firstOrCreate(['name' => 'Superadmin', 'guard_name' => 'web'])->syncPermissions($perms);
    Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web'])->syncPermissions($perms);

    $this->superadmin = User::factory()->create();
    $this->superadmin->assignRole('Superadmin');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('Admin');
});

test('rtl locales are detected', function () {
    expect(LanguageService::isRtl('ur'))->toBeTrue()
        ->and(LanguageService::isRtl('ar'))->toBeTrue()
        ->and(LanguageService::isRtl('en'))->toBeFalse();
});

test('admin login page renders in urdu right-to-left', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('lang="ur" dir="rtl"', false)
        ->assertSee('لاگ ان');
});

test('admin panel renders in urdu right-to-left', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('lang="ur" dir="rtl"', false)
        ->assertSee('ہوم');
});

test('a non-superadmin cannot switch the panel back to english through the session', function () {
    $this->actingAs($this->admin)
        ->withSession(['locale' => 'en'])
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('lang="ur"', false);
});

test('a superadmin can still switch the panel to english', function () {
    $this->actingAs($this->superadmin)
        ->withSession(['locale' => 'en'])
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('lang="en" dir="ltr"', false);
});

test('cms menu items are hidden from admin but shown to superadmin', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee(route('admin.media.index'), false);

    $this->actingAs($this->superadmin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee(route('admin.media.index'), false);
});

test('validation errors are shown in urdu', function () {
    $this->from(route('login'))
        ->post(route('login'), [])
        ->assertSessionHasErrors();

    $errors = collect(session('errors')->all())->implode(' ');
    expect($errors)->toContain('لازمی');
});

test('rtl sidebar slide-out applies only below the lg breakpoint so the expanded desktop sidebar stays visible', function () {
    $this->actingAs($this->admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('rtl:max-lg:translate-x-full', false)
        ->assertDontSee("'-translate-x-full rtl:translate-x-full'", false);
});

test('isSuperadmin is case-insensitive', function () {
    $lower = User::factory()->create();
    $lower->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']));

    expect($this->superadmin->isSuperadmin())->toBeTrue()
        ->and($lower->fresh()->isSuperadmin())->toBeTrue()
        ->and($this->admin->isSuperadmin())->toBeFalse();
});
