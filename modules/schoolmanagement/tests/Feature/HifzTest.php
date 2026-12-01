<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\HifzRecord;
use Modules\SchoolManagement\Models\SchoolClass;
use Modules\SchoolManagement\Models\Student;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    foreach (['school_hifz.record', 'school_hifz.view'] as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }
    Role::firstOrCreate(['name' => 'hifz_teacher', 'guard_name' => 'web'])->syncPermissions(['school_hifz.record', 'school_hifz.view']);
    Role::firstOrCreate(['name' => 'hifz_viewer', 'guard_name' => 'web'])->syncPermissions(['school_hifz.view']);

    $this->teacher = User::factory()->create();
    $this->teacher->assignRole('hifz_teacher');
    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('hifz_viewer');

    $this->class = SchoolClass::factory()->create();
    $this->ali = Student::factory()->create(['class_id' => $this->class->id, 'campus_id' => $this->class->campus_id, 'student_name' => 'Ali', 'enrollment_status' => 'enrolled', 'status' => true]);
    $this->umar = Student::factory()->create(['class_id' => $this->class->id, 'campus_id' => $this->class->campus_id, 'student_name' => 'Umar', 'enrollment_status' => 'enrolled', 'status' => true]);
});

function hifzPayload(array $entries, int $classId, ?string $date = null): array
{
    return ['class_id' => $classId, 'date' => $date ?? now()->toDateString(), 'entries' => $entries];
}

test('daily sheet lists the class students', function () {
    $sheet = $this->actingAs($this->teacher)
        ->get(route('school.hifz.index', ['class_id' => $this->class->id]))
        ->assertOk()
        ->viewData('sheet');

    expect($sheet->pluck('student.student_name')->all())->toBe(['Ali', 'Umar']);
});

test('saving lessons stores filled rows and skips empty ones', function () {
    $this->actingAs($this->teacher)->post(route('school.hifz.store'), hifzPayload([
        $this->ali->id => ['sabaq' => 'Para 5, page 3', 'sabqi' => 'Para 4', 'manzil' => 'Para 1-2', 'quality' => 'good'],
        $this->umar->id => ['sabaq' => '', 'sabqi' => '', 'manzil' => '', 'quality' => '', 'remarks' => ''],
    ], $this->class->id))->assertRedirect();

    expect(HifzRecord::count())->toBe(1)
        ->and(HifzRecord::first())->student_id->toBe($this->ali->id)->quality->toBe('good');
});

test('re-saving the same day updates the record, and clearing a row removes it', function () {
    $this->actingAs($this->teacher)->post(route('school.hifz.store'), hifzPayload([
        $this->ali->id => ['sabaq' => 'Para 5', 'quality' => 'weak'],
    ], $this->class->id));
    $this->actingAs($this->teacher)->post(route('school.hifz.store'), hifzPayload([
        $this->ali->id => ['sabaq' => 'Para 5', 'quality' => 'excellent'],
    ], $this->class->id));

    expect(HifzRecord::count())->toBe(1)->and(HifzRecord::first()->quality)->toBe('excellent');

    $this->actingAs($this->teacher)->post(route('school.hifz.store'), hifzPayload([
        $this->ali->id => ['sabaq' => '', 'quality' => ''],
    ], $this->class->id));

    expect(HifzRecord::count())->toBe(0);
});

test('invalid quality and future dates are rejected', function () {
    $this->actingAs($this->teacher)->postJson(route('school.hifz.store'), hifzPayload([
        $this->ali->id => ['sabaq' => 'x', 'quality' => 'superb'],
    ], $this->class->id, now()->addDay()->toDateString()))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['date', 'entries.' . $this->ali->id . '.quality']);
});

test('student progress page shows history, quality summary and a print view', function () {
    HifzRecord::create(['student_id' => $this->ali->id, 'date' => now()->subDay()->toDateString(), 'sabaq' => 'Para 3', 'quality' => 'good']);
    HifzRecord::create(['student_id' => $this->ali->id, 'date' => now()->toDateString(), 'sabaq' => 'Para 3b', 'quality' => 'good']);

    $response = $this->actingAs($this->viewer)->get(route('school.hifz.student', $this->ali->id))->assertOk();
    expect($response->viewData('summary')['good'])->toBe(2)
        ->and($response->viewData('records')->total())->toBe(2);

    $this->actingAs($this->viewer)
        ->get(route('school.hifz.student', ['student' => $this->ali->id, 'print' => 1]))
        ->assertOk()
        ->assertViewIs('schoolmanagement::pages.hifz.print')
        ->assertSee('Para 3b');
});

test('viewers cannot record lessons', function () {
    $this->actingAs($this->viewer)->get(route('school.hifz.index'))->assertForbidden();
    $this->actingAs($this->viewer)->post(route('school.hifz.store'), hifzPayload([
        $this->ali->id => ['sabaq' => 'x'],
    ], $this->class->id))->assertForbidden();
});
