<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\SchoolManagement\Models\FeePayment;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Models\StudentFeeChange;

/**
 * What each student is charged per month, and from which month.
 *
 * The student row holds the current rate. Each StudentFeeChange row keeps the
 * rate that applied before it, so a new fee never re-prices older months.
 */
class FeeRateService
{
    /**
     * The student's current monthly charge split into fee and food.
     *
     * @return array{monthly_fee: float, food_charges: float, total: float}
     */
    public function currentCharge(Student $student): array
    {
        return $this->charge(
            (float) $student->monthly_fee,
            $this->paysForFood($student) ? (float) $student->food_charges : 0.0
        );
    }

    /**
     * The charge that applies to one month (Y-m).
     *
     * @return array{monthly_fee: float, food_charges: float, total: float}
     */
    public function chargeFor(Student $student, string $month): array
    {
        $student->loadMissing('feeChanges');

        // The first change after this month still knows the month's rate.
        /** @var StudentFeeChange|null $next */
        $next = $student->feeChanges
            ->sortBy('effective_from')
            ->first(fn (StudentFeeChange $c) => $c->effective_from->format('Y-m') > $month);

        return $next
            ? $this->charge((float) $next->old_monthly_fee, (float) $next->old_food_charges)
            : $this->currentCharge($student);
    }

    /**
     * First month the student owes fees for.
     */
    public function firstMonth(Student $student): CarbonInterface
    {
        $date = $student->admission_date;

        // Mistyped dates such as 0001-01-01 would otherwise make centuries due.
        if (! $date || $date->year < 2000) {
            $date = $student->created_at ?? now();
        }

        return $date->copy()->startOfMonth()->min(now()->startOfMonth());
    }

    /**
     * Save fee fields on a student; months before $fromMonth keep their old rate.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(Student $student, array $attributes, string $fromMonth, ?int $userId): bool
    {
        return DB::transaction(function () use ($student, $attributes, $fromMonth, $userId) {
            $from = Carbon::createFromFormat('!Y-m', $fromMonth);
            $before = $this->chargeFor($student, $from->copy()->subMonth()->format('Y-m'));
            $current = $this->currentCharge($student);

            $student->update($attributes);

            $new = $this->currentCharge($student);
            if ($new === $current) {
                return false;
            }

            $student->feeChanges()->whereDate('effective_from', '>=', $from->toDateString())->delete();

            if ($before !== $new && $this->firstMonth($student)->lessThan($from)) {
                $student->feeChanges()->create([
                    'effective_from' => $from->toDateString(),
                    'old_monthly_fee' => $before['monthly_fee'],
                    'old_food_charges' => $before['food_charges'],
                    'changed_by' => $userId,
                ]);
            }
            $student->unsetRelation('feeChanges');

            return true;
        });
    }

    /**
     * Enrolled students with their fee and what came in for this month.
     *
     * @param  int[]|null  $studentIds  only these students
     * @return Collection<int, array<string, mixed>>
     */
    public function sheet(?int $campusId, ?int $classId, ?array $studentIds = null): Collection
    {
        $students = Student::query()
            ->with('schoolClass:id,name')
            ->where('enrollment_status', 'enrolled')
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->when($classId, fn ($q) => $q->where('class_id', $classId))
            ->when($studentIds !== null, fn ($q) => $q->whereKey($studentIds))
            ->orderBy('class_id')
            ->orderBy('student_name')
            ->get();

        $lines = FeePayment::query()
            ->notCancelled()
            ->whereDate('fee_month', now()->startOfMonth()->toDateString())
            ->whereIn('student_id', $students->modelKeys())
            ->orderBy('id')
            ->get()
            ->groupBy('student_id');

        return $students->toBase()->map(function (Student $s) use ($lines) {
            $monthLines = $lines->get($s->id, collect());
            $charge = $this->currentCharge($s);
            $due = (float) ($monthLines->first()?->month_due ?? $charge['total']);
            $settled = (float) $monthLines->sum(fn (FeePayment $l) => (float) $l->amount_paid + (float) $l->discount);

            return [
                'id' => $s->id,
                'name' => $s->student_name,
                'father' => $s->father_name,
                'admission_no' => $s->admission_no,
                'class' => $s->schoolClass?->name,
                'pays_food' => $this->paysForFood($s),
                'fee' => $charge['monthly_fee'],
                'food' => $charge['food_charges'],
                'paid' => (float) $monthLines->sum('amount_paid'),
                'remaining' => round(max($due - $settled, 0), 2),
            ];
        });
    }

    /**
     * Save the rows of the fee list that actually changed.
     *
     * @param  array<int|string, array{monthly_fee: mixed, food_charges?: mixed}>  $rows  keyed by student id
     * @return int number of students whose charge changed
     */
    public function saveSheet(array $rows, string $fromMonth, ?int $campusId, ?int $userId): int
    {
        return DB::transaction(function () use ($rows, $fromMonth, $campusId, $userId) {
            $students = Student::query()
                ->with('feeChanges')
                ->whereKey(array_keys($rows))
                ->where('enrollment_status', 'enrolled')
                ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
                ->lockForUpdate()
                ->get();

            return $students->filter(function (Student $student) use ($rows, $fromMonth, $userId) {
                $row = $rows[$student->id];
                $attributes = ['monthly_fee' => (float) $row['monthly_fee']];
                if ($this->paysForFood($student) && isset($row['food_charges'])) {
                    $attributes['food_charges'] = (float) $row['food_charges'];
                }

                return $this->update($student, $attributes, $fromMonth, $userId);
            })->count();
        });
    }

    /**
     * Only non-resident students who eat at the madrasa pay for food.
     */
    public function paysForFood(Student $student): bool
    {
        return $student->residential_status === 'non_resident' && $student->food_at_madrasa;
    }

    /**
     * @return array{monthly_fee: float, food_charges: float, total: float}
     */
    private function charge(float $fee, float $food): array
    {
        return ['monthly_fee' => $fee, 'food_charges' => $food, 'total' => round($fee + $food, 2)];
    }
}
