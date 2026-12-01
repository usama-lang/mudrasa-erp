<?php

declare(strict_types=1);

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\MenuService\AdminMenuService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    foreach (['user.view', 'role.view', 'user.create'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web'], ['group_name' => explode('.', $name)[0]]);
    }
    Role::firstOrCreate(['name' => 'office', 'guard_name' => 'web'])->syncPermissions(['user.view', 'role.view', 'user.create']);

    $this->user = User::factory()->create();
    $this->user->assignRole('office');
});

test('the header shows the madrasa name and address', function () {
    config(['settings.app_name' => 'Jamia Test', 'settings.contact_address' => 'Main Road, Lahore']);

    $this->actingAs($this->user)
        ->get(route('admin.home'))
        ->assertOk()
        ->assertSee('class="header-info', false)
        ->assertSee('Jamia Test')
        ->assertSee('Main Road, Lahore');
});

test('home shows madrasa detail cards and pastel tiles', function () {
    config(['settings.contact_phone' => '0300-1112223', 'settings.contact_email' => 'info@jamia.test']);

    $this->actingAs($this->user)
        ->get(route('admin.home'))
        ->assertOk()
        ->assertSee('0300-1112223')
        ->assertSee('info@jamia.test')
        ->assertSee('class="tile tile-', false)
        ->assertSee(route('admin.users.index'), false);
});

test('login page uses the split portal layout with the site name', function () {
    config(['settings.app_name' => 'Jamia Test', 'settings.site_tagline' => 'Ilm aur amal ka markaz']);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('auth-visual', false)
        ->assertSee('auth-form-panel', false)
        ->assertSee('Jamia Test')
        ->assertSee('Ilm aur amal ka markaz');
});

test('login visual panel shows the madrasa photo by default and the logo badge on top', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('has-photo', false)
        ->assertSee('images/auth/login-bg.jpg', false)
        ->assertSee('auth-logo-badge', false);

    config(['settings.auth_login_background' => '/storage/custom-bg.jpg', 'settings.site_logo_lite' => '/storage/logo.png']);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('/storage/custom-bg.jpg', false)
        ->assertSee('/storage/logo.png', false);
});

test('sidebar renders labelled nav, icon boxes for sections and dots for nested links', function () {
    $html = $this->actingAs($this->user)->get(route('admin.home'))->assertOk()->getContent();

    expect($html)->toContain('<nav aria-label="' . __('Main') . '"')
        ->toContain('class="menu-icon"')
        ->toContain('class="menu-dot"')
        ->toContain('aria-controls="access-control-submenu"')
        ->toContain('menu-item-logout');
});

test('the menu is built once per request and reused', function () {
    $this->actingAs($this->user);

    $first = app(AdminMenuService::class)->getMenuOnce();
    $second = app(AdminMenuService::class)->getMenuOnce();

    expect($second)->toBe($first);
});

test('theme migrations only replace factory defaults or the previous theme values', function () {
    DB::table('settings')->updateOrInsert(['option_name' => 'theme_primary_color'], ['option_value' => '#635bff']);
    DB::table('settings')->updateOrInsert(['option_name' => 'sidebar_bg_lite'], ['option_value' => '#123456']);
    DB::table('settings')->updateOrInsert(['option_name' => 'navbar_bg_lite'], ['option_value' => '#FFFFFF']);

    (require database_path('migrations/2026_11_27_000001_apply_madrasa_theme_settings.php'))->up();
    (require database_path('migrations/2026_11_28_000001_apply_portal_theme_settings.php'))->up();

    $value = fn (string $key) => DB::table('settings')->where('option_name', $key)->value('option_value');

    expect($value('theme_primary_color'))->toBe('#1f2433')   // default → espresso → portal
        ->and($value('navbar_bg_lite'))->toBe('#ffffff')
        ->and($value('sidebar_bg_lite'))->toBe('#123456');   // customised: untouched
});
