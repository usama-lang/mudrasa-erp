<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Modules\SchoolManagement\Models\Account;
use Modules\SchoolManagement\Models\AccountFund;
use Modules\SchoolManagement\Models\VoucherLine;

/**
 * Read-only accounting reports. Cancelled vouchers never count.
 * Amounts: "net" is debit − credit; reports flip the sign for credit-nature accounts.
 */
class AccountReportService
{
    /**
     * Posted lines, filtered by date range, fund and campus.
     */
    public function lines(?string $from = null, ?string $to = null, ?int $fundId = null, ?int $campusId = null, bool $before = false): Builder
    {
        return VoucherLine::query()
            ->join('school_acc_vouchers as v', 'v.id', '=', 'school_acc_voucher_lines.voucher_id')
            ->whereNull('v.cancelled_at')
            ->when($campusId, fn ($q) => $q->where('v.campus_id', $campusId))
            ->when($fundId, fn ($q) => $q->where('school_acc_voucher_lines.fund_id', $fundId))
            ->when($before && $from, fn ($q) => $q->whereDate('v.date', '<', $from))
            ->when(! $before && $from, fn ($q) => $q->whereDate('v.date', '>=', $from))
            ->when(! $before && $to, fn ($q) => $q->whereDate('v.date', '<=', $to));
    }

    /**
     * Debit/credit totals per account.
     *
     * @return Collection<int, object{account_id: int, debit: float, credit: float}>
     */
    public function totalsByAccount(Builder $lines): Collection
    {
        return $lines
            ->selectRaw('school_acc_voucher_lines.account_id, SUM(school_acc_voucher_lines.debit) as debit, SUM(school_acc_voucher_lines.credit) as credit')
            ->groupBy('school_acc_voucher_lines.account_id')
            ->get()
            ->keyBy('account_id');
    }

    /**
     * Account ledger with opening balance and running balance.
     *
     * @return array{opening: float, rows: Collection, closing: float, total_debit: float, total_credit: float}
     */
    public function ledger(Account $account, string $from, string $to, ?int $fundId, ?int $campusId): array
    {
        $before = $this->lines($from, null, $fundId, $campusId, true)->where('school_acc_voucher_lines.account_id', $account->id);
        $opening = round((float) $before->sum('school_acc_voucher_lines.debit') - (float) (clone $before)->sum('school_acc_voucher_lines.credit'), 2);

        $rows = $this->lines($from, $to, $fundId, $campusId)
            ->where('school_acc_voucher_lines.account_id', $account->id)
            ->orderBy('v.date')
            ->orderBy('v.id')
            ->get([
                'school_acc_voucher_lines.*', 'v.voucher_no', 'v.type as voucher_type', 'v.date as voucher_date',
                'v.party', 'v.description as voucher_description', 'v.id as v_id',
            ]);

        $running = $opening;
        $rows = $rows->map(function ($row) use (&$running) {
            $running = round($running + (float) $row->debit - (float) $row->credit, 2);
            $row->running = $running;

            return $row;
        });

        return [
            'opening' => $opening,
            'rows' => $rows,
            'closing' => $running,
            'total_debit' => round((float) $rows->sum('debit'), 2),
            'total_credit' => round((float) $rows->sum('credit'), 2),
        ];
    }

    /**
     * Trial balance as of a date: every account with a balance, on its debit or credit side.
     *
     * @return array{rows: Collection, total_debit: float, total_credit: float}
     */
    public function trialBalance(string $asOf, ?int $fundId, ?int $campusId): array
    {
        $totals = $this->totalsByAccount($this->lines(null, $asOf, $fundId, $campusId));

        $rows = $this->postableAccounts()
            ->map(function (Account $a) use ($totals) {
                $t = $totals->get($a->id);
                $net = round((float) ($t->debit ?? 0) - (float) ($t->credit ?? 0), 2);

                return ['account' => $a, 'debit' => $net > 0 ? $net : 0.0, 'credit' => $net < 0 ? -$net : 0.0];
            })
            ->filter(fn ($r) => $r['debit'] > 0 || $r['credit'] > 0)
            ->values();

        return [
            'rows' => $rows,
            'total_debit' => round((float) $rows->sum('debit'), 2),
            'total_credit' => round((float) $rows->sum('credit'), 2),
        ];
    }

    /**
     * Income & expenditure for a period.
     *
     * @return array{income: Collection, expense: Collection, total_income: float, total_expense: float, surplus: float}
     */
    public function incomeExpenditure(string $from, string $to, ?int $fundId, ?int $campusId): array
    {
        $totals = $this->totalsByAccount($this->lines($from, $to, $fundId, $campusId));
        $section = fn (string $type, bool $creditNature) => $this->postableAccounts()
            ->where('type', $type)
            ->map(function (Account $a) use ($totals, $creditNature) {
                $t = $totals->get($a->id);
                $net = (float) ($t->debit ?? 0) - (float) ($t->credit ?? 0);

                return ['account' => $a, 'amount' => round($creditNature ? -$net : $net, 2)];
            })
            ->filter(fn ($r) => abs($r['amount']) > 0)
            ->values();

        $income = $section('income', true);
        $expense = $section('expense', false);
        $totalIncome = round((float) $income->sum('amount'), 2);
        $totalExpense = round((float) $expense->sum('amount'), 2);

        return [
            'income' => $income,
            'expense' => $expense,
            'total_income' => $totalIncome,
            'total_expense' => $totalExpense,
            'surplus' => round($totalIncome - $totalExpense, 2),
        ];
    }

    /**
     * Balance sheet as of a date. Accumulated surplus (all income − all expense
     * up to the date) is shown with the funds so both sides agree.
     *
     * @return array<string, mixed>
     */
    public function balanceSheet(string $asOf, ?int $campusId): array
    {
        $totals = $this->totalsByAccount($this->lines(null, $asOf, null, $campusId));
        $accounts = $this->postableAccounts();

        $section = fn (string $type) => $accounts->where('type', $type)
            ->map(function (Account $a) use ($totals) {
                $t = $totals->get($a->id);
                $net = (float) ($t->debit ?? 0) - (float) ($t->credit ?? 0);

                return ['account' => $a, 'amount' => round($a->isDebitNature() ? $net : -$net, 2)];
            })
            ->filter(fn ($r) => abs($r['amount']) > 0)
            ->values();

        $assets = $section('asset');
        $liabilities = $section('liability');
        $equity = $section('equity');
        $surplus = round((float) $section('income')->sum('amount') - (float) $section('expense')->sum('amount'), 2);

        $totalAssets = round((float) $assets->sum('amount'), 2);
        $totalLiabilities = round((float) $liabilities->sum('amount'), 2);
        $totalEquity = round((float) $equity->sum('amount') + $surplus, 2);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'surplus' => $surplus,
            'total_assets' => $totalAssets,
            'total_liabilities' => $totalLiabilities,
            'total_equity' => $totalEquity,
            'balanced' => abs($totalAssets - ($totalLiabilities + $totalEquity)) < 0.01,
        ];
    }

    /**
     * Per fund: balance brought forward, received, spent and balance in hand.
     * A fund's balance is what it received (income, capital) less what it spent.
     *
     * @return Collection<int, array{fund: AccountFund, opening: float, received: float, spent: float, closing: float}>
     */
    public function fundStatement(string $from, string $to, ?int $campusId): Collection
    {
        $types = Account::query()->pluck('type', 'id');
        $sum = function (Builder $lines) use ($types) {
            return $lines->selectRaw('school_acc_voucher_lines.fund_id, school_acc_voucher_lines.account_id, SUM(school_acc_voucher_lines.debit) as debit, SUM(school_acc_voucher_lines.credit) as credit')
                ->groupBy('school_acc_voucher_lines.fund_id', 'school_acc_voucher_lines.account_id')
                ->get()
                ->groupBy('fund_id')
                ->map(function ($rows) use ($types) {
                    $in = 0.0;
                    $out = 0.0;
                    foreach ($rows as $r) {
                        $type = $types[$r->account_id] ?? null;
                        if (in_array($type, ['income', 'equity'], true)) {
                            $in += (float) $r->credit - (float) $r->debit;
                        } elseif ($type === 'expense') {
                            $out += (float) $r->debit - (float) $r->credit;
                        }
                    }

                    return ['in' => round($in, 2), 'out' => round($out, 2)];
                });
        };

        $before = $sum($this->lines($from, null, null, $campusId, true));
        $during = $sum($this->lines($from, $to, null, $campusId));

        return AccountFund::query()->orderBy('id')->get()->map(function (AccountFund $fund) use ($before, $during) {
            $b = $before->get($fund->id, ['in' => 0.0, 'out' => 0.0]);
            $d = $during->get($fund->id, ['in' => 0.0, 'out' => 0.0]);
            $opening = round($b['in'] - $b['out'], 2);

            return [
                'fund' => $fund,
                'opening' => $opening,
                'received' => $d['in'],
                'spent' => $d['out'],
                'closing' => round($opening + $d['in'] - $d['out'], 2),
            ];
        });
    }

    /**
     * Headline figures for the accounts screen.
     *
     * @return array{cash: float, bank: float, month_income: float, month_expense: float}
     */
    public function overview(?int $campusId): array
    {
        $today = now()->toDateString();
        $all = $this->totalsByAccount($this->lines(null, $today, null, $campusId));
        $accounts = $this->postableAccounts();

        $balanceOf = fn (string $subType) => round((float) $accounts->where('sub_type', $subType)
            ->sum(fn (Account $a) => (float) ($all->get($a->id)->debit ?? 0) - (float) ($all->get($a->id)->credit ?? 0)), 2);

        $month = $this->incomeExpenditure(now()->startOfMonth()->toDateString(), $today, null, $campusId);

        return [
            'cash' => $balanceOf('cash'),
            'bank' => $balanceOf('bank'),
            'month_income' => $month['total_income'],
            'month_expense' => $month['total_expense'],
        ];
    }

    /**
     * @return Collection<int, Account>
     */
    public function postableAccounts(): Collection
    {
        return Account::query()->with('parent:id,name')->where('is_group', false)->orderBy('code')->get();
    }
}
