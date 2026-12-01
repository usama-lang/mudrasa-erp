<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Modules\SchoolManagement\Models\SalaryPayment;
use Modules\SchoolManagement\Models\Teacher;

class SalaryService
{
    /**
     * Monthly salary sheet: every active teacher with their payment for the month (if paid).
     *
     * @return Collection<int, array{teacher: Teacher, payment: ?SalaryPayment}>
     */
    public function sheet(string $month, ?int $campusId): Collection
    {
        $teachers = Teacher::query()
            ->with('user')
            ->where('status', 'active')
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->orderBy('employee_id')
            ->get();

        $payments = SalaryPayment::query()
            ->where('month', $month)
            ->whereIn('teacher_id', $teachers->pluck('id'))
            ->get()
            ->keyBy('teacher_id');

        return $teachers->map(fn (Teacher $t) => ['teacher' => $t, 'payment' => $payments->get($t->id)])->values();
    }

    /**
     * Record a month's salary for one teacher. A teacher can be paid once per month.
     *
     * @param  array{month: string, allowances?: ?float, deductions?: ?float, paid_on: string, method: string, remarks?: ?string}  $data
     */
    public function pay(int $teacherId, array $data, ?int $campusId, ?int $userId): SalaryPayment
    {
        $teacher = Teacher::query()
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->findOrFail($teacherId);

        if (SalaryPayment::query()->where('teacher_id', $teacher->id)->where('month', $data['month'])->exists()) {
            throw ValidationException::withMessages(['month' => bi('Salary for this month has already been paid.')]);
        }

        $basic = (float) $teacher->salary;
        $allowances = (float) ($data['allowances'] ?? 0);
        $deductions = (float) ($data['deductions'] ?? 0);

        return SalaryPayment::create([
            'teacher_id' => $teacher->id,
            'campus_id' => $teacher->campus_id,
            'month' => $data['month'],
            'basic' => $basic,
            'allowances' => $allowances,
            'deductions' => $deductions,
            'net' => $this->net($basic, $allowances, $deductions),
            'paid_on' => $data['paid_on'],
            'method' => $data['method'],
            'remarks' => $data['remarks'] ?? null,
            'paid_by' => $userId,
        ]);
    }

    public function net(float $basic, float $allowances, float $deductions): float
    {
        return round(max(0, $basic + $allowances - $deductions), 2);
    }

    /**
     * @param  array{teacher_id?: ?int, month?: ?string}  $filters
     */
    public function history(array $filters, ?int $campusId): LengthAwarePaginator
    {
        return SalaryPayment::query()
            ->with(['teacher.user'])
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->when($filters['teacher_id'] ?? null, fn ($q, $id) => $q->where('teacher_id', $id))
            ->when($filters['month'] ?? null, fn ($q, $m) => $q->where('month', $m))
            ->orderByDesc('month')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();
    }
}
