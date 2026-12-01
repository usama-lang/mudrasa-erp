<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Attendance;
use Modules\SchoolManagement\Models\SchoolClass;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Models\Teacher;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    foreach (['school_attendance.mark', 'school_attendance.view'] as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }
    Role::firstOrCreate(['name' => 'att_teacher', 'guard_name' => 'web'])->syncPermissions(['school_attendance.mark', 'school_attendance.view']);
    Role::firstOrCreate(['name' => 'att_viewer', 'guard_name' => 'web'])->syncPermissions(['school_attendance.view']);

    $this->marker = User::factory()->create();
    $this->marker->assignRole('att_teacher');
    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('att_viewer');

    $this->class = SchoolClass::factory()->create();
    $this->ali = Student::factory()->create(['class_id' => $this->class->id, 'campus_id' => $this->class->campus_id, 'student_name' => 'Ali', 'enrollment_status' => 'enrolled', 'status' => true]);
    $this->umar = Student::factory()->create(['class_id' => $this->class->id, 'campus_id' => $this->class->campus_id, 'student_name' => 'Umar', 'enrollment_status' => 'enrolled', 'status' => true]);
    $this->gone = Student::factory()->create(['class_id' => $this->class->id, 'campus_id' => $this->class->campus_id, 'student_name' => 'Gone', 'enrollment_status' => 'left_self', 'status' => true]);
});

test('the roster lists only enrolled students of the class, defaulting to present', function () {
    $response = $this->actingAs($this->marker)
        ->get(route('school.attendance.index', ['type' => 'student', 'class_id' => $this->class->id]))
        ->assertOk();

    $roster = $response->viewData('roster');
    expect($roster->pluck('name')->all())->toBe(['Ali', 'Umar'])
        ->and($roster->pluck('status')->unique()->all())->toBe(['present']);
});

test('saving a day stores one row per student and re-saving updates instead of duplicating', function () {
    $date = now()->toDateString();
    $payload = fn (string $aliStatus) => [
        'type' => 'student',
        'class_id' => $this->class->id,
        'date' => $date,
        'entries' => [
            $this->ali->id => ['status' => $aliStatus, 'remarks' => 'ill'],
            $this->umar->id => ['status' => 'present'],
        ],
    ];

    $this->actingAs($this->marker)->post(route('school.attendance.store'), $payload('absent'))->assertRedirect();
    $this->actingAs($this->marker)->post(route('school.attendance.store'), $payload('leave'))->assertRedirect();

    expect(Attendance::count())->toBe(2)
        ->and(Attendance::where('attendee_id', $this->ali->id)->value('status'))->toBe('leave')
        ->and(Attendance::where('attendee_id', $this->ali->id)->value('remarks'))->toBe('ill');
});

test('ids that are not on the roster are ignored', function () {
    $this->actingAs($this->marker)->post(route('school.attendance.store'), [
        'type' => 'student',
        'class_id' => $this->class->id,
        'date' => now()->toDateString(),
        'entries' => [
            $this->gone->id => ['status' => 'present'],
            999999 => ['status' => 'present'],
        ],
    ])->assertRedirect();

    expect(Attendance::count())->toBe(0);
});

test('future dates and bad statuses are rejected', function () {
    $this->actingAs($this->marker)->postJson(route('school.attendance.store'), [
        'type' => 'student',
        'class_id' => $this->class->id,
        'date' => now()->addDay()->toDateString(),
        'entries' => [$this->ali->id => ['status' => 'sleeping']],
    ])->assertUnprocessable()->assertJsonValidationErrors(['date', 'entries.' . $this->ali->id . '.status']);
});

test('teachers can be marked too', function () {
    $teacher = Teacher::factory()->create(['status' => 'active']);

    $this->actingAs($this->marker)->post(route('school.attendance.store'), [
        'type' => 'teacher',
        'date' => now()->toDateString(),
        'entries' => [$teacher->id => ['status' => 'late']],
    ])->assertRedirect();

    expect(Attendance::where('attendee_type', 'teacher')->where('attendee_id', $teacher->id)->value('status'))->toBe('late');
});

test('monthly report totals each status and has a print view', function () {
    $month = now()->format('Y-m');
    Attendance::create(['date' => now()->startOfMonth()->toDateString(), 'attendee_type' => 'student', 'attendee_id' => $this->ali->id, 'class_id' => $this->class->id, 'status' => 'present']);
    Attendance::create(['date' => now()->startOfMonth()->addDay()->toDateString(), 'attendee_type' => 'student', 'attendee_id' => $this->ali->id, 'class_id' => $this->class->id, 'status' => 'absent']);

    $response = $this->actingAs($this->viewer)
        ->get(route('school.attendance.report', ['type' => 'student', 'class_id' => $this->class->id, 'month' => $month]))
        ->assertOk();

    $ali = $response->viewData('grid')['rows']->firstWhere('id', $this->ali->id);
    expect($ali['totals'])->toMatchArray(['present' => 1, 'absent' => 1, 'leave' => 0, 'late' => 0])
        ->and($ali['days'][1])->toBe('present')
        ->and($ali['days'][2])->toBe('absent');

    $this->actingAs($this->viewer)
        ->get(route('school.attendance.report', ['type' => 'student', 'class_id' => $this->class->id, 'month' => $month, 'print' => 1]))
        ->assertOk()
        ->assertViewIs('schoolmanagement::pages.attendance.print');
});

test('viewers cannot mark attendance', function () {
    $this->actingAs($this->viewer)->get(route('school.attendance.index'))->assertForbidden();
    $this->actingAs($this->viewer)->post(route('school.attendance.store'), [
        'type' => 'student', 'class_id' => $this->class->id, 'date' => now()->toDateString(),
        'entries' => [$this->ali->id => ['status' => 'present']],
    ])->assertForbidden();
});
