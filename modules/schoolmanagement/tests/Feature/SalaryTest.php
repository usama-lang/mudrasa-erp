<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\SalaryPayment;
use Modules\SchoolManagement\Models\Teacher;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    foreach (['school_salary.pay', 'school_salary.view'] as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }
    Role::firstOrCreate(['name' => 'sal_accountant', 'guard_name' => 'web'])->syncPermissions(['school_salary.pay', 'school_salary.view']);
    Role::firstOrCreate(['name' => 'sal_viewer', 'guard_name' => 'web'])->syncPermissions(['school_salary.view']);

    $this->accountant = User::factory()->create();
    $this->accountant->assignRole('sal_accountant');
    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('sal_viewer');

    $this->teacher = Teacher::factory()->create(['salary' => 30000, 'status' => 'active']);
    $this->month = now()->format('Y-m');
});

function payPayload(array $overrides = []): array
{
    return array_merge([
        'month' => now()->format('Y-m'),
        'allowances' => 2000,
        'deductions' => 500,
        'paid_on' => now()->toDateString(),
        'method' => 'cash',
        'remarks' => 'Eid bonus',
    ], $overrides);
}

test('the salary sheet lists active teachers and their base salary', function () {
    Teacher::factory()->create(['status' => 'inactive']);

    $sheet = $this->actingAs($this->accountant)
        ->get(route('school.salaries.index', ['month' => $this->month]))
        ->assertOk()
        ->viewData('sheet');

    expect($sheet)->toHaveCount(1)
        ->and($sheet->first()['teacher']->id)->toBe($this->teacher->id)
        ->and($sheet->first()['payment'])->toBeNull();
});

test('paying a salary records basic, allowances, deductions and net', function () {
    $this->actingAs($this->accountant)
        ->post(route('school.salaries.pay', $this->teacher->id), payPayload())
        ->assertRedirect(route('school.salaries.index', ['month' => $this->month]));

    $payment = SalaryPayment::firstOrFail();
    expect((float) $payment->basic)->toBe(30000.0)
        ->and((float) $payment->allowances)->toBe(2000.0)
        ->and((float) $payment->deductions)->toBe(500.0)
        ->and((float) $payment->net)->toBe(31500.0)
        ->and($payment->paid_by)->toBe($this->accountant->id)
        ->and($payment->campus_id)->toBe($this->teacher->campus_id);
});

test('a teacher cannot be paid twice for the same month', function () {
    $this->actingAs($this->accountant)->post(route('school.salaries.pay', $this->teacher->id), payPayload());
    $this->actingAs($this->accountant)
        ->postJson(route('school.salaries.pay', $this->teacher->id), payPayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['month']);

    expect(SalaryPayment::count())->toBe(1);
});

test('net salary never goes below zero', function () {
    $this->actingAs($this->accountant)->post(route('school.salaries.pay', $this->teacher->id), payPayload(['allowances' => 0, 'deductions' => 50000]));

    expect((float) SalaryPayment::first()->net)->toBe(0.0);
});

test('bad input is rejected', function () {
    $this->actingAs($this->accountant)
        ->postJson(route('school.salaries.pay', $this->teacher->id), payPayload(['month' => '2026-13', 'method' => 'gold', 'deductions' => -5, 'paid_on' => now()->addDay()->toDateString()]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['month', 'method', 'deductions', 'paid_on']);
});

test('history, slip and cancelling a payment', function () {
    $this->actingAs($this->accountant)->post(route('school.salaries.pay', $this->teacher->id), payPayload());
    $payment = SalaryPayment::firstOrFail();

    $this->actingAs($this->viewer)->get(route('school.salaries.history'))->assertOk()
        ->assertViewHas('payments', fn ($p) => $p->total() === 1);
    $this->actingAs($this->viewer)->get(route('school.salaries.slip', $payment->id))->assertOk()
        ->assertSee('31,500.00');

    $this->actingAs($this->accountant)->delete(route('school.salaries.destroy', $payment->id))->assertRedirect();
    expect(SalaryPayment::count())->toBe(0);
});

test('view-only users cannot pay or cancel', function () {
    $this->actingAs($this->viewer)->get(route('school.salaries.index'))->assertForbidden();
    $this->actingAs($this->viewer)->post(route('school.salaries.pay', $this->teacher->id), payPayload())->assertForbidden();
});
