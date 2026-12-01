<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\SchoolManagement\Models\FeePayment;
use Modules\SchoolManagement\Models\FeeReceipt;
use Modules\SchoolManagement\Models\Student;

class FeeService
{
    /** How many months ahead can be paid in advance. */
    public const ADVANCE_MONTHS = 3;

    /**
     * The student's current monthly charge split into fee and food.
     *
     * @return array{monthly_fee: float, food_charges: float, total: float}
     */
    public function currentCharge(Student $student): array
    {
        $monthlyFee = (float) $student->monthly_fee;
        $food = ($student->residential_status === 'non_resident' && $student->food_at_madrasa)
            ? (float) $student->food_charges
            : 0.0;

        return ['monthly_fee' => $monthlyFee, 'food_charges' => $food, 'total' => round($monthlyFee + $food, 2)];
    }

    /**
     * Every month that still has something to pay: from admission up to this
     * month, plus a few months in advance.
     *
     * @return array<int, array{month: string, label: string, due: float, paid: float, remaining: float, advance: bool}>
     */
    public function dues(Student $student): array
    {
        $charge = $this->currentCharge($student);
        $thisMonth = now()->startOfMonth();
        $start = ($student->admission_date ?? $thisMonth)->copy()->startOfMonth();
        if ($start->greaterThan($thisMonth)) {
            $start = $thisMonth->copy();
        }
        $end = $thisMonth->copy()->addMonths(self::ADVANCE_MONTHS);

        $lines = FeePayment::query()
            ->notCancelled()
            ->where('student_id', $student->id)
            ->whereBetween('fee_month', [$start->toDateString(), $end->copy()->endOfMonth()->toDateString()])
            ->orderBy('id')
            ->get(['fee_month', 'month_due', 'monthly_fee', 'food_charges', 'amount_paid', 'discount'])
            ->groupBy(fn (FeePayment $l) => $l->fee_month->format('Y-m'));

        $dues = [];
        for ($cursor = $start->copy(); $cursor->lessThanOrEqualTo($end); $cursor->addMonth()) {
            $key = $cursor->format('Y-m');
            $monthLines = $lines->get($key, collect());

            $due = $monthLines->isNotEmpty()
                ? (float) ($monthLines->first()->month_due ?? ((float) $monthLines->first()->monthly_fee + (float) $monthLines->first()->food_charges))
                : $charge['total'];
            $paid = (float) $monthLines->sum(fn ($l) => (float) $l->amount_paid + (float) $l->discount);
            $remaining = round(max($due - $paid, 0), 2);

            if ($remaining <= 0) {
                continue;
            }

            $dues[] = [
                'month' => $key,
                'label' => $cursor->copy()->locale(app()->getLocale())->translatedFormat('F Y'),
                'due' => $due,
                'paid' => $paid,
                'remaining' => $remaining,
                'advance' => $cursor->greaterThan($thisMonth),
            ];
        }

        return $dues;
    }

    /**
     * Take a payment for one or more months and issue one receipt.
     *
     * The discount is applied first, then the amount received, oldest month
     * first. A month the money does not reach is left unpaid.
     *
     * @param  array{student_id: int, months: string[], discount?: ?float, amount_paid: float, payment_date?: ?string, payment_method: string, notes?: ?string}  $data
     */
    public function collect(array $data, ?int $userId): FeeReceipt
    {
        return DB::transaction(function () use ($data, $userId) {
            /** @var Student $student */
            $student = Student::query()->lockForUpdate()->findOrFail($data['student_id']);

            $dues = collect($this->dues($student))->keyBy('month');
            $months = collect($data['months'])->unique()->sort()->values();

            $unknown = $months->reject(fn ($m) => $dues->has($m));
            if ($unknown->isNotEmpty()) {
                throw ValidationException::withMessages(['months' => bi('One of the selected months is already paid. Reload and try again.')]);
            }

            $selected = $months->map(fn ($m) => $dues->get($m));
            $totalDue = round((float) $selected->sum('remaining'), 2);
            $discount = round((float) ($data['discount'] ?? 0), 2);
            $amount = round((float) $data['amount_paid'], 2);

            if ($discount > $totalDue) {
                throw ValidationException::withMessages(['discount' => bi('Discount cannot be more than the amount due.')]);
            }
            if ($amount > round($totalDue - $discount, 2)) {
                throw ValidationException::withMessages(['amount_paid' => bi('Amount received is more than the amount due.')]);
            }
            if ($amount + $discount <= 0) {
                throw ValidationException::withMessages(['amount_paid' => bi('Enter the amount received.')]);
            }

            $receipt = FeeReceipt::create([
                'receipt_no' => $this->nextReceiptNo(),
                'student_id' => $student->id,
                'campus_id' => $student->campus_id,
                'total_due' => $totalDue,
                'discount' => $discount,
                'amount_paid' => $amount,
                'payment_date' => $data['payment_date'] ?? now()->toDateString(),
                'payment_method' => $data['payment_method'],
                'notes' => $data['notes'] ?? null,
                'collected_by' => $userId,
            ]);

            $charge = $this->currentCharge($student);
            $discountLeft = $discount;
            $amountLeft = $amount;

            foreach ($selected as $due) {
                $d = min($discountLeft, $due['remaining']);
                $p = min($amountLeft, round($due['remaining'] - $d, 2));
                if ($d + $p <= 0) {
                    continue;
                }
                $discountLeft = round($discountLeft - $d, 2);
                $amountLeft = round($amountLeft - $p, 2);
                $isFirstLine = $due['paid'] <= 0;

                FeePayment::create([
                    'receipt_id' => $receipt->id,
                    'receipt_no' => $receipt->receipt_no,
                    'student_id' => $student->id,
                    'campus_id' => $student->campus_id,
                    'department_id' => $student->department_id,
                    'class_id' => $student->class_id,
                    'section_id' => $student->section_id,
                    'fee_month' => $due['month'] . '-01',
                    // The month's charge is counted once, on its first line.
                    'monthly_fee' => $isFirstLine ? $charge['monthly_fee'] : 0,
                    'food_charges' => $isFirstLine ? $charge['food_charges'] : 0,
                    'month_due' => $due['due'],
                    'amount_paid' => $p,
                    'discount' => $d,
                    'balance' => 0,
                    'payment_date' => $receipt->payment_date,
                    'payment_method' => $receipt->payment_method,
                    'collected_by' => $userId,
                    'notes' => $receipt->notes,
                    'status' => 'paid',
                ]);

                $this->recalculateMonth($student->id, $due['month']);
            }

            return $receipt->load('lines');
        });
    }

    /**
     * Cancel a receipt: its lines stop counting and the months become due again.
     */
    public function cancel(FeeReceipt $receipt, string $reason, ?int $userId): FeeReceipt
    {
        return DB::transaction(function () use ($receipt, $reason, $userId) {
            if ($receipt->isCancelled()) {
                return $receipt;
            }

            $receipt->update([
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancel_reason' => $reason,
            ]);

            $receipt->lines()->get()
                ->map(fn (FeePayment $l) => $l->fee_month->format('Y-m'))
                ->unique()
                ->each(fn ($month) => $this->recalculateMonth($receipt->student_id, $month));

            return $receipt->fresh();
        });
    }

    /**
     * Keep a month's lines consistent: the first counted line carries the
     * month's charge, every line's balance is the amount still owed after it,
     * and its status follows from that.
     */
    public function recalculateMonth(int $studentId, string $month): void
    {
        $all = FeePayment::query()
            ->with('receipt:id,cancelled_at')
            ->where('student_id', $studentId)
            ->whereDate('fee_month', $month . '-01')
            ->orderBy('id')
            ->get();

        $active = $all->filter(fn (FeePayment $l) => ! $l->receipt?->isCancelled())->values();
        if ($active->isEmpty()) {
            return;
        }

        // The month's charge snapshot lives on its earliest line (cancelled or not).
        $source = $all->first(fn (FeePayment $l) => (float) $l->monthly_fee + (float) $l->food_charges > 0) ?? $all->first();
        $due = (float) ($source->month_due ?? ((float) $source->monthly_fee + (float) $source->food_charges));
        $remaining = $due;

        foreach ($active as $i => $line) {
            $remaining = round(max($remaining - (float) $line->amount_paid - (float) $line->discount, 0), 2);

            $line->forceFill([
                'monthly_fee' => $i === 0 ? (float) $source->monthly_fee : 0,
                'food_charges' => $i === 0 ? (float) $source->food_charges : 0,
                'month_due' => $due,
                'balance' => $remaining,
                'status' => $remaining > 0 ? 'partial' : ((float) $line->amount_paid > 0 ? 'paid' : 'waived'),
            ])->save();
        }
    }

    /**
     * Next receipt number for this year: FR-2026-00001, FR-2026-00002, …
     * Called inside the collect() transaction; the row lock serialises counters.
     */
    public function nextReceiptNo(): string
    {
        $prefix = 'FR-' . now()->format('Y') . '-';

        $last = FeeReceipt::query()
            ->where('receipt_no', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('receipt_no')
            ->value('receipt_no');

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /**
     * Build a filtered fee report query result.
     */
    public function getMonthlyReport(array $filters): Collection
    {
        return $this->reportQuery($filters)
            ->with(['student', 'campus', 'schoolClass', 'section', 'collectedBy'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * Shared query builder for report filters (cancelled receipts excluded).
     */
    public function reportQuery(array $filters)
    {
        return FeePayment::query()
            ->notCancelled()
            ->when($filters['campus_id'] ?? null, fn ($q, $v) => $q->where('campus_id', $v))
            ->when($filters['department_id'] ?? null, fn ($q, $v) => $q->where('department_id', $v))
            ->when($filters['class_id'] ?? null, fn ($q, $v) => $q->where('class_id', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['month_from'] ?? null, function ($q, $v) {
                $q->whereDate('fee_month', '>=', Carbon::createFromFormat('Y-m', $v)->startOfMonth());
            })
            ->when($filters['month_to'] ?? null, function ($q, $v) {
                $q->whereDate('fee_month', '<=', Carbon::createFromFormat('Y-m', $v)->endOfMonth());
            });
    }

    /**
     * Dashboard statistics for the school dashboard and the fee screen.
     *
     * @return array{this_month_collection: float, today_collection: float, pending_dues: int, total_payments: int, non_resident_eating: int, resident_students: int}
     */
    public function getDashboardStats(?int $campusId = null): array
    {
        $monthStart = now()->startOfMonth();

        $receipts = FeeReceipt::query()
            ->active()
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId));

        $thisMonthCollection = (clone $receipts)
            ->whereBetween('payment_date', [$monthStart->toDateString(), now()->endOfMonth()->toDateString()])
            ->sum('amount_paid');

        $todayCollection = (clone $receipts)
            ->whereDate('payment_date', now()->toDateString())
            ->sum('amount_paid');

        $students = Student::query()
            ->where('enrollment_status', 'enrolled')
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId));

        $totalEnrolled = (clone $students)->count();

        $paidThisMonthStudentIds = FeePayment::query()
            ->notCancelled()
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->whereDate('fee_month', $monthStart->toDateString())
            ->where('balance', '<=', 0)
            ->pluck('student_id')
            ->unique();

        return [
            'this_month_collection' => (float) $thisMonthCollection,
            'today_collection' => (float) $todayCollection,
            'pending_dues' => max($totalEnrolled - $paidThisMonthStudentIds->count(), 0),
            'total_payments' => (clone $receipts)->count(),
            'non_resident_eating' => (clone $students)->where('residential_status', 'non_resident')->where('food_at_madrasa', true)->count(),
            'resident_students' => (clone $students)->where('residential_status', 'resident')->count(),
        ];
    }
}
