<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Campus;
use Modules\SchoolManagement\Models\CampusUser;
use Modules\SchoolManagement\Models\HifzExam;
use Modules\SchoolManagement\Models\HifzExamSubject;
use Modules\SchoolManagement\Models\SchoolClass;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Services\HifzExamResultService;
use Modules\SchoolManagement\Services\HifzExamService;
use Modules\SchoolManagement\Services\HifzExamSetupService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    foreach (['school_exam.view', 'school_exam.marks', 'school_exam.manage'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']));
    $this->admin->givePermissionTo(['school_exam.view', 'school_exam.marks', 'school_exam.manage']);

    $this->exam = HifzExam::create(['name' => 'سہ ماہی', 'exam_date' => '2026-12-10']);
    $this->sub = HifzExamSubject::query()->orderBy('sort_order')->pluck('id', 'name');
    $this->classA = SchoolClass::factory()->create(['name' => 'الف']);
    $this->classB = SchoolClass::factory()->create(['name' => 'ب']);

    // Spread a total over the subjects, filling each one in turn; null = no marks.
    $this->pupil = function (string $name, SchoolClass $class, ?float $paras, ?float $total, array $data = []) {
        $s = Student::factory()->create(['student_name' => $name, 'class_id' => $class->id, 'para_quantity' => $paras, 'enrollment_status' => 'enrolled'] + $data);
        if ($total !== null) {
            $marks = [];
            foreach (HifzExamSubject::query()->orderBy('sort_order')->get() as $subject) {
                $give = min($total, $subject->total_marks);
                $total -= $give;
                $marks[$subject->id] = $subject->questions ? HifzExamSetupService::split((int) $give, 3) : [$give];
            }
            app(HifzExamService::class)->saveRow($this->exam->fresh(), $s->id, ['marks' => $marks], null, null);
        }

        return $s;
    };
    $this->results = fn (array $filters = [], ?int $campusId = null) => app(HifzExamResultService::class)->results($this->exam->fresh(), $campusId, $filters)->keyBy('name');
});

test('the starter subjects are the seven of the result card, out of 150', function () {
    $subjects = HifzExamSubject::query()->orderBy('sort_order')->get();

    expect($subjects->pluck('total_marks', 'name')->all())->toBe([
        'ضبط' => 50, 'تجوید' => 20, 'لہجہ' => 10, 'تربیتی نصاب' => 20, 'گزشتہ جائزہ' => 10, 'حاضری' => 10, 'ترجمہ' => 30,
    ])
        ->and($subjects->sum('total_marks'))->toBe(150)
        ->and($subjects->where('in_paper', true)->sum('total_marks'))->toBe(80)
        ->and($subjects->where('in_average', true)->sum('total_marks'))->toBe(100);
});

test('percentage, grade and pass follow the marks', function (float $total, float $percentage, string $grade, bool $passed) {
    ($this->pupil)('A', $this->classA, 5, $total);
    $row = ($this->results)()['A'];

    expect($row['obtained'])->toBe($total)
        ->and($row['percentage'])->toBe($percentage)
        ->and($row['grade'])->toBe($grade)
        ->and($row['passed'])->toBe($passed);
})->with([
    [135.0, 90.0, 'A+', true],
    [134.0, 89.33, 'A', true],
    [127.0, 84.67, 'B+', true],
    [112.0, 74.67, 'C+', true],
    [97.0, 64.67, 'D', true],
    [90.0, 60.0, 'D', true],
    [89.0, 59.33, 'فیل', false],
]);

test('equal totals share a position and the next total gets the next number', function () {
    ($this->pupil)('احمد', $this->classA, 5, 135);
    ($this->pupil)('بلال', $this->classA, 7, 140);
    ($this->pupil)('حمزہ', $this->classB, 3, 140);
    ($this->pupil)('سعد', $this->classB, 6, 127);
    ($this->pupil)('عمر', $this->classA, 15, 135);
    ($this->pupil)('یوسف', $this->classB, 18, 89);
    ($this->pupil)('زید', $this->classB, 20, null);

    $positions = ($this->results)()->map(fn ($r) => [$r['class_position'], $r['category_position'], $r['overall_position']])->all();

    expect($positions)->toEqual([
        'احمد' => [2, 2, 2],
        'بلال' => [1, 1, 1],
        'حمزہ' => [1, 1, 1],
        'سعد' => [2, 3, 3],
        'عمر' => [2, 1, 2],
        'یوسف' => [3, 2, 4],          // failed students are ranked too
        'زید' => [null, null, null],
    ]);
});

test('filters and campus hide students but never change a position', function () {
    $campus = Campus::factory()->create();
    ($this->pupil)('First', $this->classA, 5, 140);
    ($this->pupil)('Second', $this->classB, 6, 130, ['campus_id' => $campus->id]);

    expect(($this->results)(['class_id' => $this->classB->id])->map(fn ($r) => $r['category_position'])->all())->toBe(['Second' => 2])
        ->and(($this->results)([], $campus->id)->map(fn ($r) => $r['overall_position'])->all())->toBe(['Second' => 2])
        ->and(($this->results)(['para_to' => 5.0])->keys()->all())->toBe(['First'])
        ->and(($this->results)(['para_from' => 6.0])->keys()->all())->toBe(['Second']);
});

test('the state filter finds passed, failed, missing, full attendance and gardan', function () {
    ($this->pupil)('Full', $this->classA, 5, 150);
    ($this->pupil)('Fail', $this->classA, 5, 60);
    $none = ($this->pupil)('None', $this->classA, 5, null);
    app(HifzExamService::class)->saveRow($this->exam->fresh(), $none->id, ['gardan' => true], null, null);
    $names = fn (string $state) => ($this->results)(['state' => $state])->keys()->all();

    expect($names('passed'))->toBe(['Full'])
        ->and($names('failed'))->toBe(['Fail'])
        ->and($names('missing'))->toBe(['None'])
        ->and($names('full_attendance'))->toBe(['Full'])
        ->and($names('gardan'))->toBe(['None']);
});

test('averages divide by every student and the pass percentage by those who appeared', function () {
    ($this->pupil)('A', $this->classA, 5, 150);
    ($this->pupil)('B', $this->classA, 5, 50);     // 50 of zabt, nothing else
    ($this->pupil)('C', $this->classA, 5, null);
    ($this->pupil)('D', $this->classA, 5, null);
    $structure = app(HifzExamSetupService::class)->forExam($this->exam->fresh());

    $summary = app(HifzExamResultService::class)->summary(($this->results)(), $structure);

    expect($summary)->toMatchArray(['students' => 4, 'appeared' => 2, 'passed' => 1, 'failed' => 1, 'pass_percentage' => 50.0])
        ->and($summary['averages'][$this->sub['ضبط']])->toBe(50.0)        // 100 of 4 × 50
        ->and($summary['averages'][$this->sub['ترجمہ']])->toBe(25.0)      // 30 of 4 × 30
        ->and($summary['overall_average'])->toBe(37.5);                   // 150 of 4 × 100
});

test('each group names only three per subject and counts the rest with equal marks', function () {
    foreach (['A' => 150, 'B' => 150, 'C' => 140, 'D' => 130, 'E' => 120] as $name => $total) {
        ($this->pupil)($name, $this->classA, 5, $total);
    }
    $structure = app(HifzExamSetupService::class)->forExam($this->exam->fresh());
    [$group] = app(HifzExamResultService::class)->groups(($this->results)(), $structure, 'class');

    expect(array_map(fn ($t) => [$t['position'], $t['name']], $group['top']['total']['names']))->toBe([[1, 'A'], [1, 'B'], [2, 'C']])
        ->and($group['top']['total']['more'])->toBe(0)
        // All five have 50 in zabt: the better overall result is named first.
        ->and(array_column($group['top'][$this->sub['ضبط']]['names'], 'name'))->toBe(['A', 'B', 'C'])
        ->and($group['top'][$this->sub['ضبط']]['more'])->toBe(2);
});

test('five students make two fronts and two backs, each result behind its own cover', function () {
    foreach (['P1', 'P2', 'P3', 'P4', 'P5'] as $name) {
        ($this->pupil)($name, $this->classA, 5, 120);
    }
    ($this->pupil)('NoMarks', $this->classA, 5, null);

    $html = $this->actingAs($this->admin)->get(route('school.hifz-exams.cards', $this->exam->id))->assertOk()->assertDontSee('NoMarks')->getContent();
    $sheets = array_slice(explode('<section class="sheet">', $html), 1);
    $names = fn (string $sheet) => preg_match_all('/<strong>(P\d)<\/strong>/', $sheet, $m) ? $m[1] : [];

    expect($sheets)->toHaveCount(4)
        ->and($names($sheets[0]))->toBe(['P1', 'P2', 'P3', 'P4'])
        ->and($names($sheets[1]))->toBe(['P2', 'P1', 'P4', 'P3'])
        ->and($names($sheets[2]))->toBe(['P5'])
        ->and(substr_count($sheets[2], 'card empty'))->toBe(3)
        ->and(strpos($sheets[3], 'card empty'))->toBeLessThan(strpos($sheets[3], 'P5'));
});

test('a result card keeps the position it has among everyone', function () {
    ($this->pupil)('Top', $this->classA, 5, 150);
    $second = ($this->pupil)('Second', $this->classB, 5, 127);
    $none = ($this->pupil)('None', $this->classB, 5, null);

    $this->actingAs($this->admin);
    $this->get(route('school.hifz-exams.card', [$this->exam->id, $second->id]))
        ->assertOk()->assertSee('Second')->assertSee('84.67%')->assertSee('B+')
        ->assertSeeInOrder([bi('Overall position'), '2', bi('Category position'), '2', bi('Class position'), '1']);
    $this->get(route('school.hifz-exams.card', [$this->exam->id, $none->id]))->assertOk()->assertSee(bi('Not entered'))->assertDontSee(bi('Fail'));
});

test('every report and sheet opens', function () {
    ($this->pupil)('Hamza', $this->classA, 5, 120);

    $this->actingAs($this->admin);
    $this->get(route('school.hifz-exams.results', $this->exam->id))->assertOk()->assertSee('Hamza');
    foreach (['list', 'classes', 'summary', 'top_class', 'top_category'] as $report) {
        $response = $this->get(route('school.hifz-exams.print', [$this->exam->id, 'report' => $report]))->assertOk();
        $report === 'summary' ? $response->assertSee(bi('Overall average')) : $response->assertSee('Hamza');
    }
    foreach (['exam', 'entry', 'seating'] as $type) {
        $this->get(route('school.hifz-exams.sheets', [$this->exam->id, $type]))->assertOk()->assertSee('Hamza');
    }
    $this->get(route('school.hifz-exams.sheets', [$this->exam->id, 'overview']))->assertOk()->assertSee('1–13');
    $this->get(route('school.hifz-exams.sheets', [$this->exam->id, 'other']))->assertNotFound();
});

test('campus staff cannot open a card of the other campus', function () {
    $s = ($this->pupil)('Other', $this->classA, 5, 120);
    $staff = User::factory()->create();
    $staff->givePermissionTo('school_exam.view');
    CampusUser::create(['campus_id' => Campus::factory()->create()->id, 'user_id' => $staff->id, 'role_type' => 'accounts_exam', 'is_active' => true, 'created_by' => $staff->id]);

    $this->actingAs($staff->fresh())->get(route('school.hifz-exams.card', [$this->exam->id, $s->id]))->assertNotFound();
    $this->get(route('school.hifz-exams.cards', $this->exam->id))->assertOk()->assertDontSee('Other');
});
