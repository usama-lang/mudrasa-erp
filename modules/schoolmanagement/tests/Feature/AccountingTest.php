<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\SchoolManagement\Models\Account;
use Modules\SchoolManagement\Models\AccountFund;
use Modules\SchoolManagement\Models\Voucher;
use Modules\SchoolManagement\Models\VoucherLine;
use Modules\SchoolManagement\Services\AccountingService;
use Modules\SchoolManagement\Services\AccountReportService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

pest()->use(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(VerifyCsrfToken::class);

    $perms = ['school_accounts.view', 'school_accounts.entry', 'school_accounts.cancel', 'school_accounts.manage'];
    foreach ($perms as $p) {
        Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
    }
    Role::firstOrCreate(['name' => 'acc_head', 'guard_name' => 'web'])->syncPermissions($perms);
    Role::firstOrCreate(['name' => 'acc_viewer', 'guard_name' => 'web'])->syncPermissions(['school_accounts.view']);

    $this->accountant = User::factory()->create();
    $this->accountant->assignRole('acc_head');
    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('acc_viewer');

    // Cash, bank and capital come from the migrations; the rest are made here.
    $this->cash = Account::where('code', '1100')->firstOrFail();
    $this->bank = Account::where('code', '1200')->firstOrFail();
    $this->capital = Account::where('code', '3100')->firstOrFail();
    $incomeGroup = Account::where('code', '4000')->value('id');
    $expenseGroup = Account::where('code', '5000')->value('id');
    $this->fees = Account::factory()->income()->create(['code' => '7100', 'name' => 'Fees', 'parent_id' => $incomeGroup]);
    $this->donations = Account::factory()->income()->create(['code' => '7110', 'name' => 'Donations', 'parent_id' => $incomeGroup]);
    $this->zakatIncome = Account::factory()->income()->create(['code' => '7200', 'name' => 'Zakat received', 'parent_id' => $incomeGroup]);
    $this->salaries = Account::factory()->create(['code' => '8100', 'name' => 'Salaries', 'parent_id' => $expenseGroup]);
    $this->food = Account::factory()->create(['code' => '8200', 'name' => 'Student food', 'parent_id' => $expenseGroup, 'zakat_eligible' => true]);
    $this->general = AccountFund::factory()->create(['code' => 'GEN', 'name' => 'General']);
    $this->zakat = AccountFund::factory()->restricted()->create(['code' => 'ZAK', 'name' => 'Zakat']);

    $this->svc = app(AccountingService::class);
    $this->reports = app(AccountReportService::class);
});

function voucher(array $data): array
{
    return array_merge(['date' => now()->toDateString(), 'party' => 'Test', 'description' => 'test'], $data);
}

test('the chart holds only cash, bank, capital and one income account per fund', function () {
    $seeded = Account::where('is_group', false)->whereNotIn('id', [$this->fees->id, $this->donations->id, $this->zakatIncome->id, $this->salaries->id, $this->food->id])
        ->orderBy('code')->pluck('name', 'code')->all();

    expect($seeded)->toBe([
        '1100' => 'نقد (کیش ان ہینڈ)',
        '1200' => 'بینک',
        '3100' => 'ابتدائی سرمایہ',
        '4110' => 'مدرسہ فیس',
        '4120' => 'اسکول فیس',
        '4130' => 'مسجد تعمیر',
        '4140' => 'مسجد بکس فنڈ',
        '4150' => 'ٹرسٹ',
    ]);
});

test('starter accounts already used in a voucher are kept', function () {
    $old = Account::factory()->create(['code' => '5900', 'name' => 'Old misc']);
    $this->svc->createVoucher(voucher(['type' => 'payment', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $old->id, 'amount' => 10]]]), null, null);

    (require base_path('modules/schoolmanagement/database/migrations/2026_12_08_000002_replace_default_accounts.php'))->up();

    expect(Account::where('code', '5900')->exists())->toBeTrue()
        ->and(Account::where('code', '4140')->count())->toBe(1);
});

test('the madrasa funds are seeded', function () {
    expect($this->cash->sub_type)->toBe('cash')
        ->and(AccountFund::whereIn('code', ['MFEE', 'SFEE', 'MTAM', 'MBOX', 'TRST'])->pluck('name')->all())
        ->toEqualCanonicalizing(['مدرسہ فیس', 'اسکول فیس', 'مسجد تعمیر', 'مسجد بکس فنڈ', 'ٹرسٹ'])
        ->and(AccountFund::whereIn('code', ['SAD', 'ATY', 'FEE', 'TAM'])->exists())->toBeFalse();
});

test('starter funds already used in a voucher are kept', function () {
    $fund = AccountFund::factory()->create(['code' => 'SAD', 'name' => 'Old']);
    $this->svc->createVoucher(voucher(['type' => 'receipt', 'fund_id' => $fund->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $this->fees->id, 'amount' => 10]]]), null, null);

    (require base_path('modules/schoolmanagement/database/migrations/2026_12_08_000001_replace_default_account_funds.php'))->up();

    expect(AccountFund::where('code', 'SAD')->exists())->toBeTrue()
        ->and(AccountFund::where('code', 'MBOX')->count())->toBe(1);
});

test('a receipt voucher debits cash and credits the income lines, and opens for printing', function () {
    $response = $this->actingAs($this->accountant)->post(route('school.accounts.vouchers.store'), voucher([
        'type' => 'receipt', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id,
        'items' => [
            ['account_id' => $this->fees->id, 'amount' => 3000],
            ['account_id' => $this->donations->id, 'amount' => 2000],
        ],
    ]));

    $voucher = Voucher::firstOrFail();
    $response->assertRedirect(route('school.accounts.vouchers.show', ['voucher' => $voucher->id, 'print' => 1]));

    expect($voucher->voucher_no)->toBe('RV-' . now()->format('Y') . '-0001')
        ->and((float) $voucher->amount)->toBe(5000.0)
        ->and((float) VoucherLine::where('account_id', $this->cash->id)->value('debit'))->toBe(5000.0)
        ->and((float) VoucherLine::sum('debit'))->toBe((float) VoucherLine::sum('credit'));
});

test('a payment voucher credits cash and debits the expense', function () {
    $this->svc->createVoucher(voucher(['type' => 'payment', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id,
        'items' => [['account_id' => $this->salaries->id, 'amount' => 1200]]]), null, $this->accountant->id);

    expect((float) VoucherLine::where('account_id', $this->cash->id)->value('credit'))->toBe(1200.0)
        ->and((float) VoucherLine::where('account_id', $this->salaries->id)->value('debit'))->toBe(1200.0)
        ->and(Voucher::first()->voucher_no)->toStartWith('PV-');
});

test('a journal voucher must balance', function () {
    $this->actingAs($this->accountant)->postJson(route('school.accounts.vouchers.store'), voucher([
        'type' => 'journal', 'fund_id' => $this->general->id,
        'items' => [
            ['account_id' => $this->bank->id, 'debit' => 1000],
            ['account_id' => $this->cash->id, 'credit' => 900],
        ],
    ]))->assertUnprocessable()->assertJsonValidationErrors(['items']);

    $this->svc->createVoucher(voucher(['type' => 'journal', 'fund_id' => $this->general->id, 'items' => [
        ['account_id' => $this->bank->id, 'debit' => 1000],
        ['account_id' => $this->cash->id, 'credit' => 1000],
    ]]), null, $this->accountant->id);

    expect(Voucher::where('type', 'journal')->count())->toBe(1);
});

test('zakat fund cannot be spent on non-eligible expenses unless confirmed', function () {
    $payload = voucher(['type' => 'payment', 'fund_id' => $this->zakat->id, 'cash_account_id' => $this->cash->id,
        'items' => [['account_id' => $this->salaries->id, 'amount' => 500]]]);

    $this->actingAs($this->accountant)->postJson(route('school.accounts.vouchers.store'), $payload)
        ->assertUnprocessable()->assertJsonValidationErrors(['allow_restricted']);

    // Eligible expense is fine.
    $this->svc->createVoucher(voucher(['type' => 'payment', 'fund_id' => $this->zakat->id, 'cash_account_id' => $this->cash->id,
        'items' => [['account_id' => $this->food->id, 'amount' => 500]]]), null, $this->accountant->id);

    // Confirmed override is allowed.
    $this->actingAs($this->accountant)->post(route('school.accounts.vouchers.store'), $payload + ['allow_restricted' => 1])->assertRedirect();

    expect(Voucher::count())->toBe(2);
});

test('the cash account cannot also be a line, and empty vouchers are rejected', function () {
    $this->actingAs($this->accountant)->postJson(route('school.accounts.vouchers.store'), voucher([
        'type' => 'receipt', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id,
        'items' => [['account_id' => $this->cash->id, 'amount' => 100]],
    ]))->assertUnprocessable();

    $this->actingAs($this->accountant)->postJson(route('school.accounts.vouchers.store'), voucher([
        'type' => 'receipt', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id,
        'items' => [['account_id' => $this->fees->id, 'amount' => 0]],
    ]))->assertUnprocessable()->assertJsonValidationErrors(['items']);
});

test('reports add up: ledger, trial balance, income & expenditure, balance sheet and funds', function () {
    $year = now()->startOfYear()->toDateString();
    $today = now()->toDateString();

    // Opening capital 10,000 cash; fees 5,000; zakat 4,000; salaries 3,000; food from zakat 1,500.
    $this->svc->createVoucher(voucher(['type' => 'journal', 'fund_id' => $this->general->id, 'items' => [
        ['account_id' => $this->cash->id, 'debit' => 10000], ['account_id' => $this->capital->id, 'credit' => 10000],
    ]]), null, null);
    $this->svc->createVoucher(voucher(['type' => 'receipt', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $this->fees->id, 'amount' => 5000]]]), null, null);
    $this->svc->createVoucher(voucher(['type' => 'receipt', 'fund_id' => $this->zakat->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $this->zakatIncome->id, 'amount' => 4000]]]), null, null);
    $this->svc->createVoucher(voucher(['type' => 'payment', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $this->salaries->id, 'amount' => 3000]]]), null, null);
    $this->svc->createVoucher(voucher(['type' => 'payment', 'fund_id' => $this->zakat->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $this->food->id, 'amount' => 1500]]]), null, null);

    $ledger = $this->reports->ledger($this->cash, $year, $today, null, null);
    expect($ledger['closing'])->toBe(14500.0)->and($ledger['rows'])->toHaveCount(5);

    $tb = $this->reports->trialBalance($today, null, null);
    expect($tb['total_debit'])->toBe($tb['total_credit'])->and($tb['total_debit'])->toBe(19000.0);

    $ie = $this->reports->incomeExpenditure($year, $today, null, null);
    expect($ie['total_income'])->toBe(9000.0)->and($ie['total_expense'])->toBe(4500.0)->and($ie['surplus'])->toBe(4500.0);

    $bs = $this->reports->balanceSheet($today, null);
    expect($bs['total_assets'])->toBe(14500.0)->and($bs['balanced'])->toBeTrue()->and($bs['surplus'])->toBe(4500.0);

    $funds = $this->reports->fundStatement($year, $today, null)->keyBy(fn ($r) => $r['fund']->code);
    expect($funds['ZAK']['received'])->toBe(4000.0)
        ->and($funds['ZAK']['spent'])->toBe(1500.0)
        ->and($funds['ZAK']['closing'])->toBe(2500.0)
        ->and($funds['GEN']['closing'])->toBe(12000.0);
});

test('a cancelled voucher drops out of every report', function () {
    $v = $this->svc->createVoucher(voucher(['type' => 'receipt', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $this->fees->id, 'amount' => 700]]]), null, null);

    $this->actingAs($this->accountant)->post(route('school.accounts.vouchers.cancel', $v->id), ['cancel_reason' => 'Duplicate'])
        ->assertRedirect(route('school.accounts.vouchers.index'));

    expect($v->fresh()->isCancelled())->toBeTrue()
        ->and($this->reports->trialBalance(now()->toDateString(), null, null)['total_debit'])->toBe(0.0);
});

test('voucher numbers run in sequence per type and year', function () {
    $make = fn () => $this->svc->createVoucher(voucher(['type' => 'receipt', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $this->fees->id, 'amount' => 10]]]), null, null);
    $make();
    $second = $make();

    expect($second->voucher_no)->toBe('RV-' . now()->format('Y') . '-0002');
});

test('screens and print pages render', function () {
    $v = $this->svc->createVoucher(voucher(['type' => 'payment', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $this->salaries->id, 'amount' => 900]]]), null, $this->accountant->id);

    $this->actingAs($this->accountant)->get(route('school.accounts.vouchers.index'))->assertOk()->assertSee($v->voucher_no);
    $this->actingAs($this->accountant)->get(route('school.accounts.vouchers.create', ['type' => 'receipt']))->assertOk();
    $this->actingAs($this->accountant)->get(route('school.accounts.vouchers.show', ['voucher' => $v->id, 'print' => 1]))->assertOk()->assertSee('window.print()', false);
    $this->actingAs($this->accountant)->get(route('school.accounts.chart'))->assertOk();

    foreach (['ledger', 'trial-balance', 'income-expenditure', 'balance-sheet', 'funds'] as $report) {
        $this->actingAs($this->viewer)->get(route("school.accounts.reports.$report"))->assertOk();
        $this->actingAs($this->viewer)->get(route("school.accounts.reports.$report", ['print' => 1]))->assertOk()->assertSee('doc-title', false);
    }
});

test('chart of accounts: add an account and a fund; a used account keeps its type', function () {
    $this->actingAs($this->accountant)->post(route('school.accounts.chart.store'), [
        'code' => '5960', 'name' => 'Transport', 'type' => 'expense', 'parent_id' => Account::where('code', '5000')->value('id'),
    ])->assertRedirect();
    expect(Account::where('code', '5960')->exists())->toBeTrue();

    $this->actingAs($this->accountant)->post(route('school.accounts.funds.store'), ['code' => 'QRB', 'name' => 'Qurbani'])->assertRedirect();
    expect(AccountFund::where('code', 'QRB')->exists())->toBeTrue();

    $this->svc->createVoucher(voucher(['type' => 'payment', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $this->salaries->id, 'amount' => 1]]]), null, null);
    $this->actingAs($this->accountant)->put(route('school.accounts.chart.update', $this->salaries->id), [
        'code' => '5100', 'name' => 'Salaries', 'type' => 'income',
    ])->assertRedirect();
    expect($this->salaries->fresh())->type->toBe('expense')->name->toBe('Salaries');
});

test('viewers cannot enter, cancel or change the chart', function () {
    $this->actingAs($this->viewer)->get(route('school.accounts.vouchers.create'))->assertForbidden();
    $this->actingAs($this->viewer)->post(route('school.accounts.vouchers.store'), voucher(['type' => 'receipt', 'fund_id' => $this->general->id]))->assertForbidden();
    $this->actingAs($this->viewer)->get(route('school.accounts.chart'))->assertForbidden();
});

test('a receipt voucher prints on the madrasa slip, a payment voucher keeps the voucher layout', function () {
    $make = fn (string $type, Account $account) => $this->svc->createVoucher(voucher(['type' => $type, 'party' => 'Haji Sahib', 'fund_id' => $this->general->id, 'cash_account_id' => $this->cash->id, 'items' => [['account_id' => $account->id, 'amount' => 1500]]]), null, $this->accountant->id);

    $this->actingAs($this->accountant)->get(route('school.accounts.vouchers.show', $make('receipt', $this->fees)->id))
        ->assertOk()
        ->assertViewIs('schoolmanagement::pages.accounts.vouchers.receipt')
        ->assertSee('Haji Sahib')
        ->assertSee('1,500/-')
        ->assertSee('رسید نمبر');

    $this->actingAs($this->accountant)->get(route('school.accounts.vouchers.show', $make('payment', $this->salaries)->id))
        ->assertOk()
        ->assertViewIs('schoolmanagement::pages.accounts.vouchers.print');
});
