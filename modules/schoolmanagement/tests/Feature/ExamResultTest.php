<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Exam;
use Modules\SchoolManagement\Models\ExamMark;
use Modules\SchoolManagement\Models\SchoolClass;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Models\Subject;
use Modules\SchoolManagement\Services\ResultService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    foreach (['school_exam.manage', 'school_exam.marks', 'school_exam.view'] as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }
    Role::firstOrCreate(['name' => 'exam_boss', 'guard_name' => 'web'])->syncPermissions(['school_exam.manage', 'school_exam.marks', 'school_exam.view']);
    Role::firstOrCreate(['name' => 'exam_reader', 'guard_name' => 'web'])->syncPermissions(['school_exam.view']);

    $this->boss = User::factory()->create();
    $this->boss->assignRole('exam_boss');
    $this->reader = User::factory()->create();
    $this->reader->assignRole('exam_reader');

    $this->class = SchoolClass::factory()->create();
    $this->quran = Subject::factory()->create(['class_id' => $this->class->id, 'name' => 'Quran', 'total_marks' => 100, 'pass_marks' => 40, 'sort_order' => 1]);
    $this->fiqh = Subject::factory()->create(['class_id' => $this->class->id, 'name' => 'Fiqh', 'total_marks' => 50, 'pass_marks' => 20, 'sort_order' => 2]);

    $make = fn (string $name) => Student::factory()->create(['class_id' => $this->class->id, 'campus_id' => $this->class->campus_id, 'student_name' => $name, 'enrollment_status' => 'enrolled']);
    $this->ali = $make('Ali');
    $this->umar = $make('Umar');
    $this->zaid = $make('Zaid');
    $this->bilal = $make('Bilal');

    $this->exam = Exam::factory()->create(['class_id' => $this->class->id, 'campus_id' => $this->class->campus_id, 'name' => 'Annual']);
});

test('subjects can be added, with pass marks no higher than total', function () {
    $this->actingAs($this->boss)->post(route('school.subjects.store'), [
        'class_id' => $this->class->id, 'name' => 'Hadith', 'total_marks' => 100, 'pass_marks' => 40,
    ])->assertRedirect();
    expect(Subject::where('name', 'Hadith')->exists())->toBeTrue();

    $this->actingAs($this->boss)->postJson(route('school.subjects.store'), [
        'class_id' => $this->class->id, 'name' => 'Quran', 'total_marks' => 50, 'pass_marks' => 60,
    ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'pass_marks']);
});

test('creating an exam goes straight to marks entry', function () {
    $response = $this->actingAs($this->boss)->post(route('school.exams.store'), [
        'class_id' => $this->class->id, 'name' => 'Quarterly', 'session' => '1448',
    ]);

    $exam = Exam::where('name', 'Quarterly')->firstOrFail();
    $response->assertRedirect(route('school.exams.marks', $exam->id));
    expect($exam->campus_id)->toBe($this->class->campus_id);
});

test('marks are saved, capped at the subject total, and A means absent', function () {
    $this->actingAs($this->boss)->post(route('school.exams.marks.save', $this->exam->id), [
        'marks' => [
            $this->ali->id => [$this->quran->id => '120', $this->fiqh->id => 'A'],
            $this->umar->id => [$this->quran->id => '', $this->fiqh->id => '30'],
        ],
    ])->assertRedirect();

    expect(ExamMark::where('student_id', $this->ali->id)->where('subject_id', $this->quran->id)->value('obtained_marks'))->toEqual('100.00')
        ->and(ExamMark::where('student_id', $this->ali->id)->where('subject_id', $this->fiqh->id)->value('is_absent'))->toBeTrue()
        ->and(ExamMark::where('student_id', $this->umar->id)->count())->toBe(1);
});

test('invalid marks are rejected', function () {
    $this->actingAs($this->boss)->postJson(route('school.exams.marks.save', $this->exam->id), [
        'marks' => [$this->ali->id => [$this->quran->id => 'ninety']],
    ])->assertUnprocessable();
});

test('results compute totals, percentage, grade, pass/fail and shared positions', function () {
    $set = function (Student $s, ?float $q, ?float $f, bool $fAbsent = false) {
        ExamMark::create(['exam_id' => $this->exam->id, 'student_id' => $s->id, 'subject_id' => $this->quran->id, 'obtained_marks' => $q]);
        ExamMark::create(['exam_id' => $this->exam->id, 'student_id' => $s->id, 'subject_id' => $this->fiqh->id, 'obtained_marks' => $f, 'is_absent' => $fAbsent]);
    };
    $set($this->ali, 90, 45);    // 135/150 = 90%  -> ممتاز, 1st
    $set($this->umar, 80, 40);   // 120/150 = 80%  -> ممتاز, 2nd (tie)
    $set($this->zaid, 85, 35);   // 120/150 = 80%  -> ممتاز, 2nd (tie)
    $set($this->bilal, 95, null, true); // absent in Fiqh -> fail, no position

    $result = app(ResultService::class)->results($this->exam->fresh());
    $rows = $result['rows']->keyBy(fn ($r) => $r['student']->student_name);

    expect($result['max_total'])->toBe(150)
        ->and($rows['Ali'])->toMatchArray(['obtained' => 135.0, 'percentage' => 90.0, 'grade' => 'ممتاز', 'passed' => true, 'position' => 1])
        ->and($rows['Umar']['position'])->toBe(2)
        ->and($rows['Zaid']['position'])->toBe(2)
        ->and($rows['Bilal'])->toMatchArray(['passed' => false, 'position' => null, 'grade' => 'راسب']);

    // Sorted by position, failures last.
    expect($result['rows']->first()['student']->student_name)->toBe('Ali')
        ->and($result['rows']->last()['student']->student_name)->toBe('Bilal');
});

test('a subject below its pass marks fails the student even with a good percentage', function () {
    ExamMark::create(['exam_id' => $this->exam->id, 'student_id' => $this->ali->id, 'subject_id' => $this->quran->id, 'obtained_marks' => 100]);
    ExamMark::create(['exam_id' => $this->exam->id, 'student_id' => $this->ali->id, 'subject_id' => $this->fiqh->id, 'obtained_marks' => 10]);

    $ali = app(ResultService::class)->results($this->exam->fresh())['rows']->first(fn ($r) => $r['student']->id === $this->ali->id);

    expect($ali['percentage'])->toBe(73.33)
        ->and($ali['passed'])->toBeFalse()
        ->and($ali['grade'])->toBe('راسب');
});

test('grade bands follow the module config', function () {
    $service = app(ResultService::class);

    expect($service->grade(85, true))->toBe('ممتاز')
        ->and($service->grade(75, true))->toBe('جید جداً')
        ->and($service->grade(65, true))->toBe('جید')
        ->and($service->grade(45, true))->toBe('مقبول')
        ->and($service->grade(30, true))->toBe('راسب')
        ->and($service->grade(95, false))->toBe('راسب');
});

test('result sheet, print sheet and result cards render', function () {
    ExamMark::create(['exam_id' => $this->exam->id, 'student_id' => $this->ali->id, 'subject_id' => $this->quran->id, 'obtained_marks' => 70]);
    ExamMark::create(['exam_id' => $this->exam->id, 'student_id' => $this->ali->id, 'subject_id' => $this->fiqh->id, 'obtained_marks' => 30]);

    $this->actingAs($this->reader)->get(route('school.exams.results', $this->exam->id))->assertOk()->assertSee('Ali');
    $this->actingAs($this->reader)->get(route('school.exams.results', ['exam' => $this->exam->id, 'print' => 1]))
        ->assertOk()->assertViewIs('schoolmanagement::pages.exams.print-sheet');
    $this->actingAs($this->reader)->get(route('school.exams.card', ['exam' => $this->exam->id, 'student' => $this->ali->id]))
        ->assertOk()->assertSee('Ali')->assertDontSee('Umar');
    $this->actingAs($this->reader)->get(route('school.exams.card', ['exam' => $this->exam->id, 'student' => 'all']))
        ->assertOk()->assertSee('Umar');
});

test('readers cannot create exams or enter marks', function () {
    $this->actingAs($this->reader)->post(route('school.exams.store'), ['class_id' => $this->class->id, 'name' => 'X'])->assertForbidden();
    $this->actingAs($this->reader)->get(route('school.exams.marks', $this->exam->id))->assertForbidden();
    $this->actingAs($this->reader)->get(route('school.subjects.index'))->assertForbidden();
});
