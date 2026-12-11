<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Campus;
use Modules\SchoolManagement\Models\CampusUser;
use Modules\SchoolManagement\Models\HifzExam;
use Modules\SchoolManagement\Models\HifzExamCategory;
use Modules\SchoolManagement\Models\HifzExamSubject;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Services\HifzExamPaperService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    foreach (['school_exam.marks', 'school_exam.manage'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']));
    $this->admin->givePermissionTo('school_exam.manage');

    $this->exam = HifzExam::create(['name' => 'سہ ماہی', 'exam_date' => '2026-12-10']);
    $this->cat = HifzExamCategory::query()->pluck('id', 'to_para');
    $this->sub = HifzExamSubject::query()->pluck('id', 'name');
    $this->put13 = fn (array $questions) => $this->putJson(route('school.hifz-exams.paper.update', $this->exam->id), ['category_id' => $this->cat[13], 'questions' => $questions]);
});

test('the paper has zabt with its questions, and one question each for tajweed and lehja', function () {
    HifzExamSubject::find($this->sub['ضبط'])->update(['questions' => [$this->cat[13] => 3, $this->cat[30] => 5]]);

    $papers = app(HifzExamPaperService::class)->papers($this->exam)->keyBy('category');
    $marks = fn (string $category) => collect($papers[$category]['subjects'])->mapWithKeys(fn ($s) => [$s['name'] => array_column($s['questions'], 'marks')])->all();

    expect($marks('1–13'))->toBe(['ضبط' => [17, 17, 16], 'تجوید' => [20], 'لہجہ' => [10]])
        ->and($marks('1–30'))->toBe(['ضبط' => [10, 10, 10, 10, 10], 'تجوید' => [20], 'لہجہ' => [10]])
        ->and($papers['1–13']['total'])->toBe(80);
});

test('questions are saved for one category', function () {
    $this->actingAs($this->admin);
    ($this->put13)([
        $this->sub['ضبط'] => ['پہلا سوال', 'دوسرا سوال', null, 'زائد سوال'],
        $this->sub['تجوید'] => ['قلقلہ کیا ہے'],
        $this->sub['حاضری'] => ['پرچے میں نہیں'],
    ])->assertOk();

    $paper = $this->exam->fresh()->paper;
    expect(array_keys($paper))->toBe([$this->cat[13]])
        ->and($paper[$this->cat[13]][$this->sub['ضبط']])->toBe(['پہلا سوال', 'دوسرا سوال', ''])
        ->and($paper[$this->cat[13]])->not->toHaveKey($this->sub['حاضری']);

    $this->get(route('school.hifz-exams.paper', $this->exam->id))->assertOk()->assertSee('hifzExamPaper(', false);
    $sheet = fn (int $to) => $this->get(route('school.hifz-exams.sheets', [$this->exam->id, 'exam', 'blank' => 1, 'category_id' => $this->cat[$to]]))->assertOk();
    $sheet(13)->assertSee('دوسرا سوال')->assertSee('قلقلہ کیا ہے')->assertDontSee('زائد سوال');
    $sheet(30)->assertDontSee('دوسرا سوال');
});

test('the exam sheet is printed for the students of the category and class', function () {
    $a = Student::factory()->create(['student_name' => 'Hamza', 'para_quantity' => 10, 'enrollment_status' => 'enrolled']);
    Student::factory()->create(['student_name' => 'Usman', 'para_quantity' => 10, 'enrollment_status' => 'enrolled']);
    Student::factory()->create(['student_name' => 'Bilal', 'para_quantity' => 25, 'enrollment_status' => 'enrolled']);

    $url = fn (array $query) => route('school.hifz-exams.sheets', [$this->exam->id, 'exam'] + $query);
    $this->actingAs($this->admin);
    $this->get($url(['category_id' => $this->cat[13]]))->assertOk()->assertSee('Hamza')->assertSee('Usman')->assertDontSee('Bilal');
    $this->get($url(['category_id' => $this->cat[13], 'class_id' => $a->class_id]))->assertSee('Hamza')->assertDontSee('Usman');
});

test('the setup screen chooses which subjects are on the paper', function () {
    $this->actingAs($this->admin)->putJson(route('school.hifz-exams.setup.update'), [
        'categories' => [['key' => 'a', 'from' => 1, 'to' => 30]],
        'subjects' => [
            ['name' => 'ضبط', 'total' => 50, 'source' => 'manual', 'in_paper' => true, 'questions' => ['a' => 2]],
            ['name' => 'ترجمہ', 'total' => 10, 'source' => 'manual', 'in_paper' => false],
        ],
    ])->assertOk();

    expect(array_column(app(HifzExamPaperService::class)->papers($this->exam)->first()['subjects'], 'name'))->toBe(['ضبط']);
});

test('only exam managers see the paper, and a both-campus paper is written by admin', function () {
    $teacher = User::factory()->create();
    $teacher->givePermissionTo('school_exam.marks');
    $this->actingAs($teacher)->get(route('school.hifz-exams.paper', $this->exam->id))->assertForbidden();
    $this->get(route('school.hifz-exams.sheets', [$this->exam->id, 'exam']))->assertForbidden();   // it carries the questions
    $this->get(route('school.hifz-exams.sheets', [$this->exam->id, 'entry']))->assertOk();
    ($this->put13)([$this->sub['ضبط'] => ['x']])->assertForbidden();

    $campus = Campus::factory()->create();
    $staff = User::factory()->create();
    $staff->givePermissionTo('school_exam.manage');
    CampusUser::create(['campus_id' => $campus->id, 'user_id' => $staff->id, 'role_type' => 'accounts_exam', 'is_active' => true, 'created_by' => $staff->id]);
    $this->actingAs($staff->fresh());
    ($this->put13)([$this->sub['ضبط'] => ['x']])->assertForbidden();

    $this->exam->update(['campus_id' => $campus->id]);
    ($this->put13)([$this->sub['ضبط'] => ['x']])->assertOk();

    $this->exam->update(['campus_id' => Campus::factory()->create()->id]);
    ($this->put13)([$this->sub['ضبط'] => ['y']])->assertNotFound();
});
