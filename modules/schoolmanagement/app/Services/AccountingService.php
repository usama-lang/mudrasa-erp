<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\SchoolManagement\Models\Account;
use Modules\SchoolManagement\Models\AccountFund;
use Modules\SchoolManagement\Models\Voucher;

/**
 * Creates and cancels double-entry vouchers.
 *
 * Receipt and payment vouchers are entered the simple way (cash/bank account
 * plus a list of amounts); the matching debit and credit lines are built here.
 * Journal vouchers are entered as debit/credit lines and must balance.
 */
class AccountingService
{
    /**
     * @param  array{type: string, date: string, fund_id: int, party?: ?string, reference?: ?string, description?: ?string, cash_account_id?: ?int, items: array<int, array{account_id: int, description?: ?string, amount?: ?float, debit?: ?float, credit?: ?float}>, allow_restricted?: bool}  $data
     */
    public function createVoucher(array $data, ?int $campusId, ?int $userId): Voucher
    {
        $fund = AccountFund::query()->active()->findOrFail($data['fund_id']);
        $lines = $this->buildLines($data);
        $this->guardRestrictedFund($fund, $lines, (bool) ($data['allow_restricted'] ?? false));

        $total = round((float) $lines->sum('debit'), 2);

        return DB::transaction(function () use ($data, $fund, $lines, $total, $campusId, $userId) {
            $voucher = Voucher::create([
                'voucher_no' => $this->nextNumber($data['type'], $data['date']),
                'type' => $data['type'],
                'date' => $data['date'],
                'fund_id' => $fund->id,
                'campus_id' => $campusId,
                'party' => $data['party'] ?? null,
                'reference' => $data['reference'] ?? null,
                'description' => $data['description'] ?? null,
                'amount' => $total,
                'created_by' => $userId,
            ]);

            foreach ($lines as $line) {
                $voucher->lines()->create($line + ['fund_id' => $fund->id]);
            }

            return $voucher->load('lines.account');
        });
    }

    public function cancel(Voucher $voucher, string $reason, ?int $userId): Voucher
    {
        if (! $voucher->isCancelled()) {
            $voucher->update(['cancelled_at' => now(), 'cancelled_by' => $userId, 'cancel_reason' => $reason]);
        }

        return $voucher->fresh();
    }

    /**
     * Next number for the type and year: RV-2026-0001, PV-2026-0001, JV-2026-0001.
     */
    public function nextNumber(string $type, string $date): string
    {
        $prefix = Voucher::PREFIXES[$type] . '-' . substr($date, 0, 4) . '-';

        $last = Voucher::query()
            ->where('voucher_no', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('voucher_no')
            ->value('voucher_no');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Turn the entered form into balanced debit/credit lines.
     *
     * @return Collection<int, array{account_id: int, description: ?string, debit: float, credit: float}>
     */
    private function buildLines(array $data): Collection
    {
        $items = collect($data['items'] ?? []);
        $accounts = Account::query()->postable()
            ->whereIn('id', $items->pluck('account_id')->push($data['cash_account_id'] ?? null)->filter())
            ->get()
            ->keyBy('id');

        foreach ($items as $i => $item) {
            if (! $accounts->has((int) $item['account_id'])) {
                throw ValidationException::withMessages(["items.$i.account_id" => bi('Choose a valid account.')]);
            }
        }

        if ($data['type'] === 'journal') {
            $lines = $items->map(fn ($item) => [
                'account_id' => (int) $item['account_id'],
                'description' => $item['description'] ?? null,
                'debit' => round((float) ($item['debit'] ?? 0), 2),
                'credit' => round((float) ($item['credit'] ?? 0), 2),
            ])->filter(fn ($l) => $l['debit'] > 0 || $l['credit'] > 0)->values();

            if ($lines->contains(fn ($l) => $l['debit'] > 0 && $l['credit'] > 0)) {
                throw ValidationException::withMessages(['items' => bi('A line can have a debit or a credit, not both.')]);
            }
            if ($lines->count() < 2) {
                throw ValidationException::withMessages(['items' => bi('A journal voucher needs at least two lines.')]);
            }
            if (abs($lines->sum('debit') - $lines->sum('credit')) > 0.004 || $lines->sum('debit') <= 0) {
                throw ValidationException::withMessages(['items' => bi('Total debit and total credit must be equal.')]);
            }

            return $lines;
        }

        // Receipt / payment: one cash or bank account against the listed amounts.
        $cash = $accounts->get((int) ($data['cash_account_id'] ?? 0));
        if (! $cash || ! $cash->isCashOrBank()) {
            throw ValidationException::withMessages(['cash_account_id' => bi('Choose the cash or bank account.')]);
        }

        $items = $items->filter(fn ($item) => (float) ($item['amount'] ?? 0) > 0)->values();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => bi('Enter at least one amount.')]);
        }
        if ($items->contains(fn ($item) => (int) $item['account_id'] === $cash->id)) {
            throw ValidationException::withMessages(['items' => bi('The cash or bank account cannot also be a line of the same voucher.')]);
        }

        $isReceipt = $data['type'] === 'receipt';
        $total = round((float) $items->sum(fn ($item) => (float) $item['amount']), 2);

        $lines = $items->map(fn ($item) => [
            'account_id' => (int) $item['account_id'],
            'description' => $item['description'] ?? null,
            'debit' => $isReceipt ? 0.0 : round((float) $item['amount'], 2),
            'credit' => $isReceipt ? round((float) $item['amount'], 2) : 0.0,
        ]);

        $cashLine = [
            'account_id' => $cash->id,
            'description' => $data['description'] ?? null,
            'debit' => $isReceipt ? $total : 0.0,
            'credit' => $isReceipt ? 0.0 : $total,
        ];

        return $isReceipt ? $lines->prepend($cashLine)->values() : $lines->push($cashLine)->values();
    }

    /**
     * A restricted fund (zakat) may only be spent on zakat-eligible expenses,
     * unless the user explicitly confirms.
     */
    private function guardRestrictedFund(AccountFund $fund, Collection $lines, bool $allow): void
    {
        if (! $fund->is_restricted || $allow) {
            return;
        }

        $accounts = Account::query()->whereIn('id', $lines->pluck('account_id'))->get()->keyBy('id');
        $blocked = $lines->filter(function ($line) use ($accounts) {
            $account = $accounts->get($line['account_id']);

            return $line['debit'] > 0 && $account?->type === 'expense' && ! $account->zakat_eligible;
        });

        if ($blocked->isNotEmpty()) {
            $names = $blocked->map(fn ($l) => $accounts->get($l['account_id'])->name)->unique()->implode('، ');
            throw ValidationException::withMessages([
                'allow_restricted' => bi('This fund may only be spent on eligible expenses. Not eligible:') . ' ' . $names,
            ]);
        }
    }
}
