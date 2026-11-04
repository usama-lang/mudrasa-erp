<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Student;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);

    Permission::firstOrCreate(['name' => 'school_student.view', 'guard_name' => 'web']);
    $role->syncPermissions(['school_student.view']);
    $this->admin->assignRole($role);
});

test('student list data endpoint filters by search term', function () {
    Student::factory()->create(['student_name' => 'Zainab Searchable', 'admission_no' => 'ADM-SRCH-1']);
    Student::factory()->create(['student_name' => 'Other Person', 'admission_no' => 'ADM-OTHER-1']);

    $response = $this->actingAs($this->admin)
        ->getJson(route('school.students.data', ['search' => '  Searchable  ']));

    $response->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.student_name', 'Zainab Searchable')
        ->assertJsonPath('meta.total', 1);
});

test('student list data endpoint searches by admission number', function () {
    Student::factory()->create(['student_name' => 'Zainab Searchable', 'admission_no' => 'ADM-SRCH-1']);
    Student::factory()->create(['student_name' => 'Other Person', 'admission_no' => 'ADM-OTHER-1']);

    $this->actingAs($this->admin)
        ->getJson(route('school.students.data', ['search' => 'OTHER-1']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.admission_no', 'ADM-OTHER-1');
});

test('empty search returns all students', function () {
    Student::factory()->count(3)->create();

    $this->actingAs($this->admin)
        ->getJson(route('school.students.data', ['search' => '']))
        ->assertOk()
        ->assertJsonPath('meta.total', 3);
});
