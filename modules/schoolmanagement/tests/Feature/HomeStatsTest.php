<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Student;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    Permission::firstOrCreate(['name' => 'school_student.view', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'school_clerk', 'guard_name' => 'web'])->syncPermissions(['school_student.view']);

    $this->clerk = User::factory()->create();
    $this->clerk->assignRole('school_clerk');
});

test('school staff see the students tile and an enrolled-only student count on home', function () {
    Student::factory()->count(2)->create(['enrollment_status' => 'enrolled']);
    Student::factory()->create(['enrollment_status' => 'left_self']);

    $response = $this->actingAs($this->clerk)->get(route('admin.home'))->assertOk();

    $tiles = collect($response->viewData('sections'))->pluck('tiles')->flatten(1);
    expect($tiles->pluck('url'))->toContain(route('school.students.index'))
        ->not->toContain(route('school.teachers.index'));

    $studentCard = collect($response->viewData('stats'))->firstWhere('url', route('school.students.index'));
    expect($studentCard)->not->toBeNull()
        ->and($studentCard['value'])->toBe('2');
});

test('a teacher sees attendance and hifz tiles, the present-today card, and nothing they cannot open', function () {
    foreach (['school_attendance.mark', 'school_attendance.view', 'school_hifz.record'] as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }
    Role::firstOrCreate(['name' => 'madrasa_teacher', 'guard_name' => 'web'])->syncPermissions(['school_attendance.mark', 'school_attendance.view', 'school_hifz.record']);
    $teacher = User::factory()->create();
    $teacher->assignRole('madrasa_teacher');

    $response = $this->actingAs($teacher)->get(route('admin.home'))->assertOk();
    $urls = collect($response->viewData('sections'))->pluck('tiles')->flatten(1)->pluck('url');

    expect($urls)->toContain(route('school.attendance.index'))
        ->toContain(route('school.attendance.report'))
        ->toContain(route('school.hifz.index'))
        ->not->toContain(route('school.salaries.index'))
        ->not->toContain(route('school.exams.index'));

    expect(collect($response->viewData('stats'))->pluck('url'))->toContain(route('school.attendance.index'));
});

test('login no longer forces the school dashboard', function () {
    $response = $this->post(route('login'), [
        'email' => $this->clerk->email,
        'password' => 'password',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($this->clerk);
    expect($response->headers->get('Location'))->not->toBe(route('school.dashboard'));
});
