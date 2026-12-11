<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Attendance;
use Modules\SchoolManagement\Models\Campus;
use Modules\SchoolManagement\Models\CampusUser;
use Modules\SchoolManagement\Models\HifzExam;
use Modules\SchoolManagement\Models\HifzExamCategory;
use Modules\SchoolManagement\Models\HifzExamSubject;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Services\HifzExamService;
use Modules\SchoolManagement\Services\HifzExamSetupService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    $perms = ['school_exam.view', 'school_exam.marks', 'school_exam.manage'];
    foreach ($perms as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']));
    $this->admin->givePermissionTo($perms);

    $this->exam = HifzExam::create(['name' => 'سہ ماہی', 'exam_date' => '2026-12-10']);
    $this->cat = HifzExamCategory::query()->pluck('id', 'to_para');
    $this->sub = HifzExamSubject::query()->pluck('id', 'name');
    $this->zabt = $this->sub['ضبط'];

    $this->student = fn (array $data = []) => Student::factory()->create($data + ['enrollment_status' => 'enrolled', 'para_quantity' => 10]);
    $this->save = fn (Student $s, array $data, ?User $as = null) => $this->actingAs($as ?? $this->admin)
        ->patchJson(route('school.hifz-exams.rows.save', [$this->exam->id, $s->id]), $data);
    // Marks for every subject; the first number is zabt out of 50.
    $this->all = fn (int $zabt, int $other = 8) => ['marks' => $this->sub
        ->map(fn ($id, $name) => $name === 'ضبط' ? HifzExamSetupService::split($zabt, 3) : [$other])
        ->mapWithKeys(fn ($v, $name) => [$this->sub[$name] => $v])->all()];
});

test('a total is shared between questions in whole marks', function () {
    expect(HifzExamSetupService::split(50, 3))->toBe([17, 17, 16])
        ->and(HifzExamSetupService::split(50, 4))->toBe([13, 13, 12, 12])
        ->and(HifzExamSetupService::split(50, 5))->toBe([10, 10, 10, 10, 10])
        ->and(HifzExamSetupService::split(10, 1))->toBe([10]);
});

test('a student goes into the smallest range that covers the paras', function (?float $paras, ?string $expected) {
    $category = HifzExamSetupService::categoryFor($paras, app(HifzExamSetupService::class)->current()['categories']);

    expect($category ? $category['from'] . '-' . $category['to'] : null)->toBe($expected);
})->with([
    [0.5, '1-13'], [13.0, '1-13'], [13.5, '1-20'], [20.0, '1-20'], [21.0, '1-27'], [30.0, '1-30'], [0.0, null], [null, null],
]);

test('every screen opens', function () {
    ($this->student)(['student_name' => 'Hamza']);

    $this->actingAs($this->admin);
    $this->get(route('school.hifz-exams.index'))->assertOk()->assertSee('سہ ماہی');
    $this->get(route('school.hifz-exams.setup'))->assertOk()->assertSee('hifzExamSetup(', false);
    $this->get(route('school.hifz-exams.marks', $this->exam->id))->assertOk()->assertSee('Hamza');
    $this->get(route('school.hifz-exams.results', $this->exam->id))->assertOk()->assertSee('Hamza');
    foreach ([[], ['report' => 'class'], ['report' => 'category']] as $query) {
        $this->get(route('school.hifz-exams.print', [$this->exam->id] + $query))->assertOk();
    }
});

test('the setup screen saves categories, subjects and questions together', function () {
    $this->actingAs($this->admin)->putJson(route('school.hifz-exams.setup.update'), [
        'categories' => [
            ['id' => $this->cat[13], 'key' => (string) $this->cat[13], 'from' => 1, 'to' => 10],
            ['id' => null, 'key' => 'new1', 'from' => 1, 'to' => 30],
        ],
        'subjects' => [
            ['id' => $this->zabt, 'name' => 'ضبط', 'total' => 60, 'source' => 'manual', 'questions' => [$this->cat[13] => 2, 'new1' => 5]],
            ['id' => null, 'name' => 'مخارج', 'total' => 40, 'source' => 'manual', 'questions' => []],
        ],
    ])->assertOk();

    $setup = app(HifzExamSetupService::class)->current();
    $new = HifzExamCategory::where('to_para', 30)->value('id');
    expect(array_column($setup['categories'], 'to'))->toBe([10, 30])
        ->and(array_column($setup['subjects'], 'name'))->toBe(['ضبط', 'مخارج'])
        ->and($setup['subjects'][0]['id'])->toBe($this->zabt)
        ->and($setup['subjects'][0]['questions'])->toEqual([$this->cat[13] => 2, $new => 5]);
});

test('a wrong setup is refused', function (array $category, array $subject) {
    $this->actingAs($this->admin)->putJson(route('school.hifz-exams.setup.update'), [
        'categories' => [['key' => 'a', 'from' => 1, 'to' => 13], $category + ['key' => 'b', 'from' => 1, 'to' => 20]],
        'subjects' => [$subject + ['name' => 'ضبط', 'total' => 50, 'source' => 'manual', 'questions' => ['a' => 3]]],
    ])->assertUnprocessable();

    expect(HifzExamCategory::count())->toBe(4);
})->with([
    'range backwards' => [['from' => 20, 'to' => 5], []],
    'same range twice' => [['from' => 1, 'to' => 13], []],
    'no total' => [[], ['total' => 0]],
    'more questions than marks' => [[], ['total' => 2]],
]);

test('only one subject can be split into questions', function () {
    $this->actingAs($this->admin)->putJson(route('school.hifz-exams.setup.update'), [
        'categories' => [['key' => 'a', 'from' => 1, 'to' => 30]],
        'subjects' => [
            ['name' => 'ضبط', 'total' => 50, 'source' => 'manual', 'questions' => ['a' => 3]],
            ['name' => 'تجوید', 'total' => 10, 'source' => 'manual', 'questions' => ['a' => 2]],
        ],
    ])->assertUnprocessable()->assertJsonValidationErrors('subjects');
});

test('marks save per question and the first mark freezes the setup', function () {
    $s = ($this->student)();

    ($this->save)($s, ['marks' => [$this->zabt => [17, 16.5, null]]])->assertOk()
        ->assertJsonPath('row.category', '1–13')
        ->assertJsonPath('row.obtained', 33.5)
        ->assertJsonPath('row.complete', false);
    // Another teacher marks another subject: the first marks stay.
    ($this->save)($s, ['marks' => [$this->sub['تجوید'] => [9]]])->assertJsonPath('row.obtained', 42.5);

    expect($this->exam->fresh()->structure)->not->toBeNull();

    HifzExamSubject::whereKey($this->zabt)->update(['total_marks' => 90]);
    $structure = app(HifzExamSetupService::class)->forExam($this->exam->fresh());
    expect(collect($structure['subjects'])->firstWhere('id', $this->zabt)['total'])->toBe(50)
        ->and(app(HifzExamService::class)->usesOldSetup($this->exam->fresh()))->toBeTrue();
});

test('a mark above the question total, or without paras, is refused', function () {
    $s = ($this->student)();
    ($this->save)($s, ['marks' => [$this->zabt => [17, 17, 17]]])->assertUnprocessable();   // third question is out of 16
    ($this->save)($s, ['marks' => [$this->zabt => [-1]]])->assertUnprocessable();
    ($this->save)(($this->student)(['para_quantity' => null]), ['marks' => [$this->zabt => [5, 5, 5]]])->assertUnprocessable();
    ($this->save)($s, ['paras' => 31])->assertUnprocessable();

    expect($this->exam->entries()->count())->toBe(0);
});

test('paras written in the exam update the student and choose the category', function () {
    $s = ($this->student)(['para_quantity' => null]);

    ($this->save)($s, ['paras' => 22])->assertOk()->assertJsonPath('row.category', '1–27');
    expect((float) $s->fresh()->para_quantity)->toBe(22.0);

    // A later exam exists: the old one no longer changes the student.
    HifzExam::create(['name' => 'next', 'exam_date' => '2027-03-01']);
    ($this->save)($s, ['paras' => 15])->assertJsonPath('row.category', '1–20');
    expect((float) $s->fresh()->para_quantity)->toBe(22.0);
});

test('moving to a category with other questions removes only the marks that no longer fit', function () {
    HifzExamSubject::find($this->zabt)->update(['questions' => [$this->cat[13] => 3, $this->cat[20] => 5]]);
    $s = ($this->student)();
    ($this->save)($s, ['marks' => [$this->zabt => [10, 10, 10], $this->sub['لہجہ'] => [7]]]);

    ($this->save)($s, ['paras' => 18])->assertJsonPath('row.obtained', 7);
});

test('results rank complete students and share equal positions', function () {
    foreach (['A' => 50, 'B' => 45, 'C' => 45, 'D' => 20] as $name => $zabt) {
        ($this->save)(($this->student)(['student_name' => $name]), ($this->all)($zabt))->assertOk();
    }
    ($this->save)(($this->student)(['student_name' => 'E']), ['marks' => [$this->zabt => [17, 17, 16]]]);
    ($this->save)(($this->student)(['student_name' => 'F']), ['is_absent' => true]);

    $service = app(HifzExamService::class);
    $rows = $service->ranked($service->roster($this->exam->fresh(), null))->keyBy('name');

    expect($rows->map(fn ($r) => $r['position'])->all())->toEqual(['A' => 1, 'B' => 2, 'C' => 2, 'D' => 4, 'E' => null, 'F' => null])
        ->and($rows['A']['percentage'])->toBe(90.0)
        ->and($rows['A']['grade'])->toBe('ممتاز')
        ->and($rows['E']['grade'])->toBeNull();
});

test('the report gives the average and only three names per subject for classes and categories', function () {
    $first = ($this->student)(['student_name' => 'A']);
    ($this->save)($first, ($this->all)(50));
    foreach (['B' => 40, 'C' => 30, 'D' => 20] as $name => $zabt) {
        ($this->save)(($this->student)(['student_name' => $name, 'class_id' => $first->class_id]), ($this->all)($zabt));
    }
    ($this->save)(($this->student)(['student_name' => 'Z', 'para_quantity' => 25]), ($this->all)(10));

    $service = app(HifzExamService::class);
    $exam = $this->exam->fresh();
    $roster = $service->roster($exam, null);
    $class = collect($service->report($roster, $exam->structure, 'class'))->firstWhere('id', $first->class_id);
    $categories = collect($service->report($roster, $exam->structure, 'category'));

    expect(array_column($class['cells'][$this->zabt]['top'], 'name'))->toBe(['A', 'B', 'C'])
        ->and($class['cells'][$this->zabt]['average'])->toBe(70.0)                          // (100 + 80 + 60 + 40) / 4
        // Everyone has 8/10 in tajweed: the better overall result comes first.
        ->and(array_column($class['cells'][$this->sub['تجوید']]['top'], 'name'))->toBe(['A', 'B', 'C'])
        ->and(array_column($class['cells']['total']['top'], 'name'))->toBe(['A', 'B', 'C'])
        ->and($categories->pluck('label')->all())->toBe(['1–13', '1–27'])
        ->and(array_column($categories[1]['cells'][$this->zabt]['top'], 'name'))->toBe(['Z']);
});

test('attendance and the previous exam fill their subjects, leaving written marks alone', function () {
    $s = ($this->student)();
    $written = ($this->student)();
    ($this->save)($s, ($this->all)(50, 10));   // 100% in the first exam
    foreach (['present', 'present', 'late', 'absent'] as $i => $status) {
        Attendance::create(['campus_id' => $s->campus_id, 'date' => "2027-01-0" . ($i + 1), 'attendee_type' => 'student', 'attendee_id' => $s->id, 'status' => $status]);
    }

    $this->exam = HifzExam::create(['name' => 'next', 'exam_date' => '2027-03-01']);
    ($this->save)($written, ['marks' => [$this->sub['حاضری'] => [3]]]);
    $fill = fn (string $name) => $this->postJson(route('school.hifz-exams.autofill', $this->exam->id), ['subject_id' => $this->sub[$name]])->assertOk();

    $fill('حاضری')->assertJsonPath('filled', 1);
    $fill('سابقہ امتحان')->assertJsonPath('filled', 1);

    $rows = app(HifzExamService::class)->roster($this->exam->fresh(), null)->keyBy('id');
    expect($rows[$s->id]['subjects'][$this->sub['حاضری']]['obtained'])->toBe(8.0)            // 3 of 4 days = 75% of 10, rounded
        ->and($rows[$s->id]['subjects'][$this->sub['سابقہ امتحان']]['obtained'])->toBe(10.0)
        ->and($rows[$written->id]['subjects'][$this->sub['حاضری']]['obtained'])->toBe(3.0);
});

test('a new setup can be applied to a running exam and only fitting marks stay', function () {
    $s = ($this->student)();
    ($this->save)($s, ($this->all)(50, 5));
    HifzExamSubject::find($this->zabt)->update(['questions' => [$this->cat[13] => 2]]);

    $this->postJson(route('school.hifz-exams.apply-setup', $this->exam->id))->assertOk();

    $row = app(HifzExamService::class)->roster($this->exam->fresh(), null)->first();
    expect($row['subjects'][$this->zabt]['marks'])->toBe([])->and($row['obtained'])->toBe(25.0);
});

test('exams are added, changed and deleted from the popup', function () {
    $this->actingAs($this->admin);
    $this->postJson(route('school.hifz-exams.store'), ['name' => ''])->assertUnprocessable();
    $this->postJson(route('school.hifz-exams.store'), ['name' => 'سالانہ', 'exam_date' => '2027-05-01'])->assertOk()->assertJsonStructure(['url']);

    $exam = HifzExam::where('name', 'سالانہ')->firstOrFail();
    $this->putJson(route('school.hifz-exams.update', $exam->id), ['name' => 'سالانہ 1448', 'exam_date' => '2027-05-02'])->assertOk();
    expect($exam->fresh()->name)->toBe('سالانہ 1448');
    $this->deleteJson(route('school.hifz-exams.destroy', $exam->id))->assertOk();
    expect(HifzExam::find($exam->id))->toBeNull();
});

test('campus staff see and mark only their own campus', function () {
    $campus = Campus::factory()->create();
    $staff = User::factory()->create();
    $staff->assignRole(Role::firstOrCreate(['name' => 'campus_accounts_exam', 'guard_name' => 'web']));
    $staff->givePermissionTo(['school_exam.view', 'school_exam.marks', 'school_exam.manage']);
    CampusUser::create(['campus_id' => $campus->id, 'user_id' => $staff->id, 'role_type' => 'accounts_exam', 'is_active' => true, 'created_by' => $staff->id]);
    $staff = $staff->fresh();
    $other = ($this->student)(['student_name' => 'Other Campus']);
    $own = ($this->student)(['student_name' => 'Own Campus', 'campus_id' => $campus->id]);

    $this->actingAs($staff)->get(route('school.hifz-exams.marks', $this->exam->id))->assertOk()->assertSee('Own Campus')->assertDontSee('Other Campus');
    ($this->save)($own, ['paras' => 5], $staff)->assertOk();
    ($this->save)($other, ['paras' => 5], $staff)->assertNotFound();

    // An exam of both campuses belongs to Admin; a new one is always for the own campus.
    $this->deleteJson(route('school.hifz-exams.destroy', $this->exam->id))->assertNotFound();
    $this->postJson(route('school.hifz-exams.store'), ['name' => 'x', 'exam_date' => '2027-01-01', 'campus_id' => $other->campus_id])->assertOk();
    expect(HifzExam::where('name', 'x')->value('campus_id'))->toBe($campus->id);
});

test('each permission opens only its own part', function () {
    $viewer = User::factory()->create();
    $viewer->givePermissionTo('school_exam.view');
    $s = ($this->student)();

    $this->actingAs($viewer)->get(route('school.hifz-exams.results', $this->exam->id))->assertOk();
    $this->get(route('school.hifz-exams.marks', $this->exam->id))->assertForbidden();
    $this->get(route('school.hifz-exams.setup'))->assertForbidden();
    $this->putJson(route('school.hifz-exams.setup.update'), [])->assertForbidden();
    $this->postJson(route('school.hifz-exams.store'), [])->assertForbidden();
    ($this->save)($s, ['paras' => 5], $viewer)->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('school.hifz-exams.index'))->assertForbidden();
});
