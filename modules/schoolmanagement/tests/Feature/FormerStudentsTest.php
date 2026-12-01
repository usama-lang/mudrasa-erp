<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Student;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    foreach (['school_student.view', 'school_student.edit'] as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }

    Role::firstOrCreate(['name' => 'school_editor', 'guard_name' => 'web'])->syncPermissions(['school_student.view', 'school_student.edit']);
    Role::firstOrCreate(['name' => 'school_viewer', 'guard_name' => 'web'])->syncPermissions(['school_student.view']);

    $this->editor = User::factory()->create();
    $this->editor->assignRole('school_editor');

    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('school_viewer');

    $this->enrolled = Student::factory()->create(['student_name' => 'Enrolled Kid', 'enrollment_status' => 'enrolled']);
    $this->left = Student::factory()->create(['student_name' => 'Left Kid', 'enrollment_status' => 'left_self', 'leaving_date' => '2026-01-10', 'status_remarks' => 'Moved city']);
    $this->graduate = Student::factory()->create(['student_name' => 'Graduate Kid', 'enrollment_status' => 'completed', 'leaving_date' => '2026-03-01', 'status_remarks' => 'Hifz complete']);
});

test('main student list shows only enrolled students', function () {
    $names = collect($this->actingAs($this->viewer)->getJson(route('school.students.data'))->assertOk()->json('data'))->pluck('student_name');

    expect($names->all())->toBe(['Enrolled Kid']);
});

test('former list shows only students who left, filterable by reason', function () {
    $all = collect($this->actingAs($this->viewer)->getJson(route('school.students.data', ['former' => 1]))->json('data'))->pluck('student_name');
    expect($all->sort()->values()->all())->toBe(['Graduate Kid', 'Left Kid']);

    $graduates = $this->actingAs($this->viewer)
        ->getJson(route('school.students.data', ['former' => 1, 'enrollment_status' => 'completed']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.student_name', 'Graduate Kid')
        ->assertJsonPath('data.0.leaving_date', '2026-03-01')
        ->assertJsonPath('data.0.status_remarks', 'Hifz complete');
});

test('former students page renders', function () {
    $this->actingAs($this->viewer)->get(route('school.students.former'))->assertOk();
});

test('recording leaving moves a student to the former list', function () {
    $this->actingAs($this->editor)
        ->patchJson(route('school.students.leave', $this->enrolled), [
            'enrollment_status' => 'expelled',
            'leaving_date' => now()->toDateString(),
            'status_remarks' => 'Discipline',
        ])
        ->assertOk()
        ->assertJson(['success' => true]);

    expect($this->enrolled->fresh())
        ->enrollment_status->toBe('expelled')
        ->status_remarks->toBe('Discipline');
});

test('recording leaving validates its fields', function () {
    $this->actingAs($this->editor)
        ->patchJson(route('school.students.leave', $this->enrolled), [
            'enrollment_status' => 'enrolled',
            'leaving_date' => now()->addDay()->toDateString(),
            'status_remarks' => '',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['enrollment_status', 'leaving_date', 'status_remarks']);
});

test('re-admitting clears leaving details', function () {
    $this->actingAs($this->editor)
        ->patchJson(route('school.students.readmit', $this->left))
        ->assertOk();

    expect($this->left->fresh())
        ->enrollment_status->toBe('enrolled')
        ->leaving_date->toBeNull()
        ->status_remarks->toBeNull();
});

test('view-only users cannot record leaving or re-admit', function () {
    $this->actingAs($this->viewer)
        ->patchJson(route('school.students.leave', $this->enrolled), [
            'enrollment_status' => 'left_self',
            'leaving_date' => now()->toDateString(),
            'status_remarks' => 'x',
        ])
        ->assertForbidden();

    $this->actingAs($this->viewer)
        ->patchJson(route('school.students.readmit', $this->left))
        ->assertForbidden();
});
