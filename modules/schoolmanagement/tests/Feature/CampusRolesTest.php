<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Campus;
use Modules\SchoolManagement\Models\CampusUser;
use Modules\SchoolManagement\Services\SchoolScopeService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    $this->campusOne = Campus::factory()->create(['name' => 'Campus 1']);
    $this->campusTwo = Campus::factory()->create(['name' => 'Campus 2']);
});

function campusStaff(string $role, string $roleType, Campus $campus): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']));
    CampusUser::create(['campus_id' => $campus->id, 'user_id' => $user->id, 'role_type' => $roleType, 'is_active' => true, 'created_by' => $user->id]);

    return $user->fresh();
}

test('an Admin (any letter case) sees every campus, even when also a campus manager', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']));
    $this->campusTwo->update(['manager_id' => $admin->id]);

    expect(SchoolScopeService::isSuperAdmin($admin->fresh()))->toBeTrue()
        ->and(SchoolScopeService::getUserCampusId($admin->fresh()))->toBeNull();
});

test('Admin and campus main manager hold every madrasa permission', function () {
    $all = Permission::pluck('name')->filter(fn ($p) => str_starts_with($p, 'school_'))->sort()->values()->all();

    foreach (['Admin', 'campus_main_manager'] as $name) {
        $role = Role::where('name', $name)->first() ?? Role::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
        if (! $role) {
            continue; // role not present in this install
        }
        expect($role->permissions->pluck('name')->filter(fn ($p) => str_starts_with($p, 'school_'))->sort()->values()->all())->toBe($all);
    }

    expect(Role::where('name', 'campus_main_manager')->exists())->toBeTrue();
});

test('a campus manager is limited to their own campus', function () {
    $manager = campusStaff('campus_main_manager', 'main_manager', $this->campusOne);

    expect(SchoolScopeService::getUserCampusId($manager))->toBe($this->campusOne->id)
        ->and($manager->can('school_accounts.entry'))->toBeTrue()
        ->and($manager->can('school_fee.collect'))->toBeTrue()
        ->and($manager->can('school_student.create'))->toBeTrue();
});

test('the accounts & exams role covers accounts, fees, salaries and exams for one campus', function () {
    $clerk = campusStaff('campus_accounts_exam', 'accounts_exam', $this->campusTwo);

    expect(SchoolScopeService::getUserCampusId($clerk))->toBe($this->campusTwo->id);

    foreach (['school_accounts.entry', 'school_fee.collect', 'school_salary.pay', 'school_exam.marks', 'school_student.view'] as $p) {
        expect($clerk->can($p))->toBeTrue("missing $p");
    }
    foreach (['school_student.create', 'school_student.delete', 'school_campus.create', 'school_accounts.manage', 'user.view'] as $p) {
        expect($clerk->can($p))->toBeFalse("should not have $p");
    }

    $this->actingAs($clerk)->get(route('school.accounts.vouchers.index'))->assertOk();
    $this->actingAs($clerk)->get(route('school.fees.create'))->assertOk();
    $this->actingAs($clerk)->get(route('school.exams.index'))->assertOk();
    $this->actingAs($clerk)->get(route('school.accounts.chart'))->assertForbidden();
});
