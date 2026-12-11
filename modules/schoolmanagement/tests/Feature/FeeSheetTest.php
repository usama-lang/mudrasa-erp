<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Campus;
use Modules\SchoolManagement\Models\CampusUser;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Services\FeeRateService;
use Modules\SchoolManagement\Services\FeeService;
use Modules\SchoolManagement\Services\StudentService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    foreach (['school_fee.view', 'school_fee.collect', 'school_fee.set', 'school_accounts.view'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
    $this->admin = User::factory()->create();
    $this->admin->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']));
    $this->admin->givePermissionTo(['school_fee.view', 'school_fee.collect', 'school_fee.set', 'school_accounts.view']);

    $this->student = Student::factory()->create([
        'student_name' => 'Muhammad Ali',
        'monthly_fee' => 1500,
        'enrollment_status' => 'enrolled',
        'residential_status' => 'resident',
        'food_at_madrasa' => false,
        'admission_date' => now()->startOfMonth()->subMonths(2),
    ]);
    $this->m = fn (int $back) => now()->startOfMonth()->subMonths($back)->format('Y-m');
    $this->due = fn () => collect(app(FeeService::class)->dues($this->student->fresh()))->where('advance', false)->pluck('due', 'month')->all();
    $this->save = fn (array $fees, int $back = 0, ?User $as = null) => $this->actingAs($as ?? $this->admin)
        ->put(route('school.fees.sheet.update'), ['from_month' => ($this->m)($back), 'fees' => $fees]);
});

test('the list shows every enrolled student with the total and the expenses', function () {
    Student::factory()->create(['student_name' => 'Gone Student', 'enrollment_status' => 'left_self']);

    $this->actingAs($this->admin)->get(route('school.fees.sheet'))
        ->assertOk()
        ->assertSee('Muhammad Ali')
        ->assertDontSee('Gone Student')
        ->assertSee('1,500')
        ->assertSessionMissing('success')
        ->assertSee(bi('Expense this month'))
        ->assertSee(bi('Edit Fee'))
        ->assertSee('id="fee-modal-fee"', false);
});

test('a new fee applies from the chosen month and older months keep the old fee', function () {
    ($this->save)([$this->student->id => ['monthly_fee' => 2000]])->assertRedirect()->assertSessionHasNoErrors();

    expect((float) $this->student->fresh()->monthly_fee)->toBe(2000.0)
        ->and(($this->due)())->toBe([($this->m)(2) => 1500.0, ($this->m)(1) => 1500.0, ($this->m)(0) => 2000.0]);
});

test('the fee can be corrected again and dated back to admission', function () {
    ($this->save)([$this->student->id => ['monthly_fee' => 2000]]);
    ($this->save)([$this->student->id => ['monthly_fee' => 2500]]);
    expect(($this->due)())->toBe([($this->m)(2) => 1500.0, ($this->m)(1) => 1500.0, ($this->m)(0) => 2500.0]);

    ($this->save)([$this->student->id => ['monthly_fee' => 3000]], 1);
    expect(($this->due)())->toBe([($this->m)(2) => 1500.0, ($this->m)(1) => 3000.0, ($this->m)(0) => 3000.0]);

    ($this->save)([$this->student->id => ['monthly_fee' => 1000]], 2);
    expect(($this->due)())->toBe([($this->m)(2) => 1000.0, ($this->m)(1) => 1000.0, ($this->m)(0) => 1000.0])
        ->and($this->student->feeChanges()->count())->toBe(0);
});

test('a payment records the fee of its own month', function () {
    ($this->save)([$this->student->id => ['monthly_fee' => 2000]]);

    $receipt = app(FeeService::class)->collect([
        'student_id' => $this->student->id,
        'months' => [($this->m)(1), ($this->m)(0)],
        'amount_paid' => 3500,
        'payment_method' => 'cash',
    ], $this->admin->id);

    expect($receipt->lines->map(fn ($l) => (float) $l->monthly_fee)->all())->toBe([1500.0, 2000.0]);

    $row = app(FeeRateService::class)->sheet(null, null)->firstWhere('id', $this->student->id);
    expect($row['paid'])->toBe(2000.0)->and($row['remaining'])->toBe(0.0);
});

test('editing the fee on the student form does not re-price older months', function () {
    app(StudentService::class)->update($this->student->id, ['monthly_fee' => 4000]);

    expect(($this->due)())->toBe([($this->m)(2) => 1500.0, ($this->m)(1) => 1500.0, ($this->m)(0) => 4000.0]);
});

test('the popup saves one student or the whole list and answers in json', function () {
    $other = Student::factory()->create(['monthly_fee' => 1000, 'enrollment_status' => 'enrolled']);
    $put = fn (array $fees) => $this->actingAs($this->admin)
        ->putJson(route('school.fees.sheet.update'), ['from_month' => ($this->m)(0), 'fees' => $fees]);

    $put([$this->student->id => ['monthly_fee' => '2200']])->assertOk()
        ->assertJson(['success' => true, 'changed' => 1])
        ->assertJsonCount(1, 'rows')
        ->assertJsonPath('rows.0.id', $this->student->id)
        ->assertJsonPath('rows.0.fee', 2200)
        ->assertJsonPath('rows.0.remaining', 2200)
        ->assertSessionMissing('success');
    expect((float) $this->student->fresh()->monthly_fee)->toBe(2200.0)
        ->and((float) $other->fresh()->monthly_fee)->toBe(1000.0);

    $put([$this->student->id => ['monthly_fee' => 900], $other->id => ['monthly_fee' => 900]])->assertJson(['changed' => 2]);
    $put([$this->student->id => ['monthly_fee' => '']])->assertUnprocessable();
});

test('the student list shows the fee with its edit popup', function () {
    Permission::firstOrCreate(['name' => 'school_student.view', 'guard_name' => 'web']);
    $this->admin->givePermissionTo('school_student.view');

    $this->actingAs($this->admin)->get(route('school.students.index'))->assertOk()->assertSee('id="fee-modal-fee"', false);
    $this->actingAs($this->admin)->getJson(route('school.students.data'))
        ->assertOk()
        ->assertJsonPath('data.0.monthly_fee', 1500)
        ->assertJsonPath('data.0.food_charges', null);
});

test('food charges are saved only for students who pay for food', function () {
    $eats = Student::factory()->create(['monthly_fee' => 1000, 'enrollment_status' => 'enrolled', 'residential_status' => 'non_resident', 'food_at_madrasa' => true, 'food_charges' => 500]);

    ($this->save)([
        $eats->id => ['monthly_fee' => 1000, 'food_charges' => 800],
        $this->student->id => ['monthly_fee' => 1500, 'food_charges' => 800],
    ]);

    expect((float) $eats->fresh()->food_charges)->toBe(800.0)
        ->and((float) $this->student->fresh()->food_charges)->not->toBe(800.0);
});

test('bad input is refused', function () {
    ($this->save)([$this->student->id => ['monthly_fee' => -5]])->assertSessionHasErrors();
    ($this->save)([$this->student->id => ['monthly_fee' => '']])->assertSessionHasErrors();
    ($this->save)([$this->student->id => ['monthly_fee' => 10]], -1)->assertSessionHasErrors('from_month');

    expect((float) $this->student->fresh()->monthly_fee)->toBe(1500.0);
});

test('viewing needs fee permission and saving needs the set-fee permission', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole(Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']));
    $viewer->givePermissionTo('school_fee.view');
    Role::findByName('superadmin', 'web')->revokePermissionTo('school_fee.set');

    $this->actingAs($viewer)->get(route('school.fees.sheet'))->assertOk()->assertDontSee('fee-modal-fee', false);
    ($this->save)([$this->student->id => ['monthly_fee' => 1]], 0, $viewer)->assertForbidden();
    $this->actingAs(User::factory()->create())->get(route('school.fees.sheet'))->assertForbidden();
});

test('campus staff cannot see or change the other campus', function () {
    $campus = Campus::factory()->create();
    $staff = User::factory()->create();
    $staff->assignRole(Role::firstOrCreate(['name' => 'campus_accounts_exam', 'guard_name' => 'web']));
    $staff->givePermissionTo(['school_fee.view', 'school_fee.set']);
    CampusUser::create(['campus_id' => $campus->id, 'user_id' => $staff->id, 'role_type' => 'accounts_exam', 'is_active' => true, 'created_by' => $staff->id]);

    $this->actingAs($staff->fresh())->get(route('school.fees.sheet'))->assertOk()->assertDontSee('Muhammad Ali');
    ($this->save)([$this->student->id => ['monthly_fee' => 1]], 0, $staff->fresh());

    expect((float) $this->student->fresh()->monthly_fee)->toBe(1500.0);
});

test('a mistyped admission year does not make centuries of months due', function () {
    $this->student->update(['admission_date' => '0001-01-01']);

    expect(($this->due)())->toHaveCount(1);
});
