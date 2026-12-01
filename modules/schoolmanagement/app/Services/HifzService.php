<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\SchoolManagement\Models\HifzRecord;
use Modules\SchoolManagement\Models\Student;

class HifzService
{
    private const FIELDS = ['sabaq', 'sabqi', 'manzil', 'quality', 'remarks'];

    /**
     * Students of a class for one day, each with that day's record (if any).
     *
     * @return Collection<int, array{student: Student, record: ?HifzRecord}>
     */
    public function dailySheet(int $classId, string $date, ?int $campusId): Collection
    {
        $students = $this->classStudents($classId, $campusId);

        $records = HifzRecord::query()
            ->whereDate('date', $date)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        return $students->map(fn (Student $s) => ['student' => $s, 'record' => $records->get($s->id)])->values();
    }

    /**
     * Save a class's lessons for a day. Rows left completely empty are skipped
     * (and an existing record for that student/day is removed).
     *
     * @param  array<int|string, array<string, ?string>>  $entries  keyed by student id
     * @return int number of records saved
     */
    public function saveDay(int $classId, string $date, array $entries, ?int $campusId, ?int $userId): int
    {
        $allowed = $this->classStudents($classId, $campusId)->pluck('id')->flip();
        $saved = 0;

        DB::transaction(function () use ($entries, $allowed, $date, $userId, &$saved) {
            foreach ($entries as $studentId => $entry) {
                $studentId = (int) $studentId;
                if (! $allowed->has($studentId)) {
                    continue;
                }

                $values = [];
                foreach (self::FIELDS as $field) {
                    $value = isset($entry[$field]) ? trim((string) $entry[$field]) : '';
                    $values[$field] = $value === '' ? null : mb_substr($value, 0, 255);
                }

                $existing = HifzRecord::query()->where('student_id', $studentId)->whereDate('date', $date)->first();

                if (count(array_filter($values, fn ($v) => $v !== null)) === 0) {
                    $existing?->delete();

                    continue;
                }

                $values['recorded_by'] = $userId;

                if ($existing) {
                    $existing->update($values);
                } else {
                    HifzRecord::create($values + ['student_id' => $studentId, 'date' => $date]);
                }
                $saved++;
            }
        });

        return $saved;
    }

    public function history(int $studentId, int $perPage = 30): LengthAwarePaginator
    {
        return HifzRecord::query()
            ->with('recorder')
            ->where('student_id', $studentId)
            ->orderByDesc('date')
            ->paginate($perPage);
    }

    /**
     * Counts of each quality grade for a student (for the progress summary).
     *
     * @return array<string, int>
     */
    public function qualitySummary(int $studentId): array
    {
        $counts = HifzRecord::query()
            ->where('student_id', $studentId)
            ->whereNotNull('quality')
            ->selectRaw('quality, COUNT(*) as total')
            ->groupBy('quality')
            ->pluck('total', 'quality');

        return collect(HifzRecord::QUALITIES)->mapWithKeys(fn ($q) => [$q => (int) ($counts[$q] ?? 0)])->all();
    }

    /**
     * @return Collection<int, Student>
     */
    private function classStudents(int $classId, ?int $campusId): Collection
    {
        return Student::query()
            ->where('class_id', $classId)
            ->where('enrollment_status', 'enrolled')
            ->where('status', true)
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->orderBy('student_name')
            ->get(['id', 'student_name', 'father_name', 'admission_no', 'para_quantity', 'class_id', 'campus_id']);
    }
}
