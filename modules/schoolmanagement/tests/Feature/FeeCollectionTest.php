<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\FeePayment;
use Modules\SchoolManagement\Models\FeeReceipt;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Services\FeeService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    $this->admin = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'superadmin', 'guard_name' => 'web']);

    foreach (['school_campus.view', 'school_fee.view', 'school_fee.collect', 'school_fee.report', 'school_fee.delete'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }

    $role->syncPermissions(['school_campus.view', 'school_fee.view', 'school_fee.collect', 'school_fee.report', 'school_fee.delete']);
    $this->admin->assignRole($role);

    // Admitted two months ago: last month-2, last month-1 and this month are due.
    $this->student = Student::factory()->create([
        'student_name' => 'Muhammad Ali',
        'father_name' => 'Abdullah',
        'monthly_fee' => 1500,
        'residential_status' => 'resident',
        'food_at_madrasa' => false,
        'admission_date' => now()->subMonths(2)->startOfMonth(),
    ]);
    $this->m = fn (int $back) => now()->subMonths($back)->format('Y-m');
});

function pay(array $overrides = []): array
{
    return array_merge(['payment_method' => 'cash', 'discount' => 0], $overrides);
}

test('fee index lists receipts for users with permission only', function () {
    $this->actingAs($this->admin)->get(route('school.fees.index'))->assertOk();
    $this->actingAs(User::factory()->create())->get(route('school.fees.index'))->assertForbidden();
});

test('dues list every unpaid month up to now plus advance months', function () {
    $dues = collect(app(FeeService::class)->dues($this->student));

    expect($dues->where('advance', false)->pluck('month')->all())->toBe([($this->m)(2), ($this->m)(1), ($this->m)(0)])
        ->and($dues->where('advance', true))->toHaveCount(FeeService::ADVANCE_MONTHS)
        ->and($dues->first()['remaining'])->toEqual(1500.0);
});

test('several months are paid in one go on a single receipt and the receipt opens for printing', function () {
    $response = $this->actingAs($this->admin)->post(route('school.fees.store'), pay([
        'student_id' => $this->student->id,
        'months' => [($this->m)(2), ($this->m)(1), ($this->m)(0)],
        'amount_paid' => 4500,
    ]));

    $receipt = FeeReceipt::firstOrFail();
    $response->assertRedirect(route('school.fees.receipt', ['receipt' => $receipt->id, 'print' => 1]));

    expect($receipt->receipt_no)->toBe('FR-' . now()->format('Y') . '-00001')
        ->and((float) $receipt->amount_paid)->toBe(4500.0)
        ->and($receipt->lines)->toHaveCount(3)
        ->and($receipt->lines->pluck('status')->unique()->all())->toBe(['paid']);

    expect(collect(app(FeeService::class)->dues($this->student->fresh()))->where('advance', false))->toBeEmpty();
});

test('a short payment fills the oldest months first and leaves the rest due', function () {
    $this->actingAs($this->admin)->post(route('school.fees.store'), pay([
        'student_id' => $this->student->id,
        'months' => [($this->m)(2), ($this->m)(1)],
        'amount_paid' => 2000,
    ]))->assertRedirect();

    $lines = FeePayment::orderBy('fee_month')->get();
    expect($lines)->toHaveCount(2)
        ->and((float) $lines[0]->amount_paid)->toBe(1500.0)
        ->and($lines[0]->status)->toBe('paid')
        ->and((float) $lines[1]->amount_paid)->toBe(500.0)
        ->and((float) $lines[1]->balance)->toBe(1000.0)
        ->and($lines[1]->status)->toBe('partial');
});

test('the rest of a part-paid month can be paid later', function () {
    $service = app(FeeService::class);
    $service->collect(['student_id' => $this->student->id, 'months' => [($this->m)(0)], 'amount_paid' => 600, 'payment_method' => 'cash'], $this->admin->id);

    $due = collect($service->dues($this->student))->firstWhere('month', ($this->m)(0));
    expect($due['remaining'])->toEqual(900.0)->and($due['paid'])->toEqual(600.0);

    $this->actingAs($this->admin)->post(route('school.fees.store'), pay([
        'student_id' => $this->student->id,
        'months' => [($this->m)(0)],
        'amount_paid' => 900,
    ]))->assertRedirect();

    $lines = FeePayment::whereDate('fee_month', ($this->m)(0) . '-01')->orderBy('id')->get();
    expect($lines)->toHaveCount(2)
        ->and((float) $lines->sum('monthly_fee'))->toBe(1500.0)   // the charge is counted once
        ->and((float) $lines->last()->balance)->toBe(0.0)
        ->and($lines->last()->status)->toBe('paid');
});

test('discount is applied before the payment', function () {
    app(FeeService::class)->collect([
        'student_id' => $this->student->id, 'months' => [($this->m)(0)],
        'discount' => 500, 'amount_paid' => 1000, 'payment_method' => 'cash',
    ], $this->admin->id);

    $line = FeePayment::firstOrFail();
    expect((float) $line->discount)->toBe(500.0)
        ->and((float) $line->amount_paid)->toBe(1000.0)
        ->and((float) $line->balance)->toBe(0.0);
});

test('paying more than is due, or an already paid month, is rejected', function () {
    $this->actingAs($this->admin)->postJson(route('school.fees.store'), pay([
        'student_id' => $this->student->id, 'months' => [($this->m)(0)], 'amount_paid' => 2000,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['amount_paid']);

    app(FeeService::class)->collect(['student_id' => $this->student->id, 'months' => [($this->m)(0)], 'amount_paid' => 1500, 'payment_method' => 'cash'], $this->admin->id);

    $this->actingAs($this->admin)->postJson(route('school.fees.store'), pay([
        'student_id' => $this->student->id, 'months' => [($this->m)(0)], 'amount_paid' => 100,
    ]))->assertUnprocessable()->assertJsonValidationErrors(['months']);
});

test('cancelling a receipt makes its months due again and keeps it out of totals', function () {
    $receipt = app(FeeService::class)->collect(['student_id' => $this->student->id, 'months' => [($this->m)(0)], 'amount_paid' => 1500, 'payment_method' => 'cash'], $this->admin->id);

    $this->actingAs($this->admin)
        ->post(route('school.fees.cancel', $receipt->id), ['cancel_reason' => 'Wrong student'])
        ->assertRedirect(route('school.fees.index'));

    expect($receipt->fresh()->isCancelled())->toBeTrue()
        ->and(collect(app(FeeService::class)->dues($this->student))->pluck('month'))->toContain(($this->m)(0))
        ->and(app(FeeService::class)->getDashboardStats()['today_collection'])->toBe(0.0);

    $this->actingAs($this->admin)->post(route('school.fees.cancel', $receipt->id), [])->assertSessionHasErrors('cancel_reason');
});

test('receipt numbers run in sequence for the year', function () {
    $service = app(FeeService::class);
    $a = $service->collect(['student_id' => $this->student->id, 'months' => [($this->m)(2)], 'amount_paid' => 1500, 'payment_method' => 'cash'], $this->admin->id);
    $b = $service->collect(['student_id' => $this->student->id, 'months' => [($this->m)(1)], 'amount_paid' => 1500, 'payment_method' => 'cash'], $this->admin->id);

    expect($b->receipt_no)->toBe('FR-' . now()->format('Y') . '-00002')
        ->and($a->receipt_no)->not->toBe($b->receipt_no);
});

test('receipt page shows both copies, the months and the student', function () {
    $receipt = app(FeeService::class)->collect(['student_id' => $this->student->id, 'months' => [($this->m)(1), ($this->m)(0)], 'amount_paid' => 3000, 'payment_method' => 'cash'], $this->admin->id);

    app()->setLocale('ur');
    config(['app.locale' => 'ur']);

    $this->actingAs($this->admin)->get(route('school.fees.receipt', ['receipt' => $receipt->id, 'print' => 1]))
        ->assertOk()
        ->assertSee($receipt->receipt_no)
        ->assertSee('Muhammad Ali')
        ->assertSee('window.print()', false)
        ->assertSee('طالب علم کی کاپی')
        ->assertSee('کتاب نمبر')
        ->assertSee('دوپہر');
});

test('student search is quick and matches father name and admission no', function () {
    $this->actingAs($this->admin)->getJson(route('school.fees.search-student', ['q' => 'Abdullah']))
        ->assertOk()
        ->assertJsonFragment(['student_name' => 'Muhammad Ali']);

    $this->actingAs($this->admin)->getJson(route('school.fees.search-student', ['q' => $this->student->admission_no]))
        ->assertOk()
        ->assertJsonCount(1);
});

test('dues endpoint returns the student and their open months', function () {
    $this->actingAs($this->admin)->getJson(route('school.fees.dues', $this->student->id))
        ->assertOk()
        ->assertJsonPath('student.student_name', 'Muhammad Ali')
        ->assertJsonPath('student.monthly_fee', 1500)
        ->assertJsonCount(3 + FeeService::ADVANCE_MONTHS, 'dues');
});

test('the fee counter can open with a student already chosen', function () {
    $this->actingAs($this->admin)->get(route('school.fees.create', ['student' => $this->student->id]))
        ->assertOk()
        ->assertSee('Muhammad Ali');
});

test('fee report index is accessible with totals', function () {
    $this->actingAs($this->admin)->get(route('school.fees.reports.index'))->assertOk();
});

test('the migration gives existing payments their own receipt with the same number', function () {
    $id = \Illuminate\Support\Facades\DB::table('school_fee_payments')->insertGetId([
        'student_id' => $this->student->id,
        'campus_id' => $this->student->campus_id,
        'fee_month' => now()->startOfMonth()->toDateString(),
        'monthly_fee' => 1500,
        'food_charges' => 0,
        'amount_paid' => 1500,
        'discount' => 0,
        'balance' => 0,
        'payment_date' => now()->toDateString(),
        'payment_method' => 'cash',
        'receipt_no' => 'RCP-202601-0007',
        'collected_by' => $this->admin->id,
        'status' => 'paid',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    (require base_path('modules/schoolmanagement/database/migrations/2026_12_01_000001_create_school_fee_receipts_table.php'))->up();

    $line = FeePayment::findOrFail($id);
    expect($line->receipt_id)->not->toBeNull()
        ->and($line->receipt->receipt_no)->toBe('RCP-202601-0007')
        ->and((float) $line->month_due)->toBe(1500.0)
        ->and(collect(app(FeeService::class)->dues($this->student))->pluck('month'))->not->toContain(now()->format('Y-m'));
});
