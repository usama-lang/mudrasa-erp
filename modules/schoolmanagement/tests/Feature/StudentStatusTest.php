<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Campus;
use Modules\SchoolManagement\Models\CampusUser;
use Modules\SchoolManagement\Models\Student;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    foreach (['school_student.view', 'school_student.edit'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']));
    $this->admin->givePermissionTo(['school_student.view', 'school_student.edit']);

    $this->student = Student::factory()->create(['status' => true, 'enrollment_status' => 'enrolled', 'monthly_fee' => 1500]);
});

test('the status popup switches a student off and on and touches nothing else', function () {
    $url = route('school.students.status.update', $this->student->id);

    $this->actingAs($this->admin)->patchJson($url, ['status' => false])->assertOk()->assertJson(['success' => true, 'status' => false]);
    expect($this->student->fresh()->status)->toBeFalse()
        ->and($this->student->fresh()->enrollment_status)->toBe('enrolled')
        ->and((float) $this->student->fresh()->monthly_fee)->toBe(1500.0);

    $this->actingAs($this->admin)->patchJson($url, ['status' => true])->assertOk()->assertJson(['status' => true]);
    expect($this->student->fresh()->status)->toBeTrue();
});

test('status is required', function () {
    $this->actingAs($this->admin)
        ->patchJson(route('school.students.status.update', $this->student->id), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('status');
});

test('the list offers the popup only to users who can edit students', function () {
    $this->actingAs($this->admin)->get(route('school.students.index'))->assertOk()->assertSee('open-status-modal', false);

    $viewer = User::factory()->create();
    $viewer->givePermissionTo('school_student.view');
    $this->actingAs($viewer)->get(route('school.students.index'))->assertOk()->assertDontSee('open-status-modal', false);
    $this->actingAs($viewer)->patchJson(route('school.students.status.update', $this->student->id), ['status' => false])->assertForbidden();

    expect($this->student->fresh()->status)->toBeTrue();
});

test('campus staff cannot change a student of the other campus', function () {
    $staff = User::factory()->create();
    $staff->assignRole(Role::firstOrCreate(['name' => 'campus_assistant_manager', 'guard_name' => 'web']));
    $staff->givePermissionTo('school_student.edit');
    CampusUser::create(['campus_id' => Campus::factory()->create()->id, 'user_id' => $staff->id, 'role_type' => 'assistant_manager', 'is_active' => true, 'created_by' => $staff->id]);

    $this->actingAs($staff->fresh())
        ->patchJson(route('school.students.status.update', $this->student->id), ['status' => false])
        ->assertNotFound();

    expect($this->student->fresh()->status)->toBeTrue();
});
