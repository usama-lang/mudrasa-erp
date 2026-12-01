<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\SchoolManagement\Models\Attendance;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Models\Teacher;

class AttendanceService
{
    /**
     * People who can be marked: enrolled, active students of a class, or active teachers.
     *
     * @return Collection<int, array{id: int, name: string, sub: string}>
     */
    public function people(string $type, ?int $classId, ?int $campusId): Collection
    {
        if ($type === Attendance::TYPE_TEACHER) {
            return Teacher::query()
                ->with('user')
                ->where('status', 'active')
                ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
                ->orderBy('employee_id')
                ->get()
                ->map(fn (Teacher $t) => [
                    'id' => $t->id,
                    'name' => $t->user?->full_name ?? $t->employee_id,
                    'sub' => (string) ($t->designation ?? $t->employee_id),
                ]);
        }

        if (! $classId) {
            return collect();
        }

        return Student::query()
            ->where('class_id', $classId)
            ->where('enrollment_status', 'enrolled')
            ->where('status', true)
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->orderBy('student_name')
            ->get(['id', 'student_name', 'father_name', 'admission_no'])
            ->map(fn (Student $s) => [
                'id' => $s->id,
                'name' => (string) $s->student_name,
                'sub' => trim(($s->father_name ? $s->father_name . ' · ' : '') . $s->admission_no),
            ]);
    }

    /**
     * Roster for one day, with any saved status (defaults to present).
     *
     * @return Collection<int, array{id: int, name: string, sub: string, status: string, remarks: string, saved: bool}>
     */
    public function roster(string $type, ?int $classId, string $date, ?int $campusId): Collection
    {
        $people = $this->people($type, $classId, $campusId);

        $saved = Attendance::query()
            ->where('attendee_type', $type)
            ->whereDate('date', $date)
            ->whereIn('attendee_id', $people->pluck('id'))
            ->get()
            ->keyBy('attendee_id');

        return $people->map(function (array $p) use ($saved) {
            $row = $saved->get($p['id']);

            return $p + [
                'status' => $row->status ?? 'present',
                'remarks' => (string) ($row->remarks ?? ''),
                'saved' => $row !== null,
            ];
        })->values();
    }

    /**
     * Save a whole day's attendance in one go (insert or update).
     *
     * @param  array<int|string, array{status: string, remarks?: ?string}>  $entries  keyed by attendee id
     * @return int number of rows saved
     */
    public function save(string $type, ?int $classId, string $date, array $entries, ?int $campusId, ?int $userId): int
    {
        // Only people on this roster may be marked (guards against tampered ids).
        $allowed = $this->people($type, $classId, $campusId)->pluck('id')->flip();
        $now = now();

        $rows = [];
        foreach ($entries as $attendeeId => $entry) {
            $attendeeId = (int) $attendeeId;
            if (! $allowed->has($attendeeId) || ! in_array($entry['status'] ?? null, Attendance::STATUSES, true)) {
                continue;
            }

            $rows[] = [
                'campus_id' => $campusId,
                'class_id' => $type === Attendance::TYPE_STUDENT ? $classId : null,
                'date' => $date,
                'attendee_type' => $type,
                'attendee_id' => $attendeeId,
                'status' => $entry['status'],
                'remarks' => isset($entry['remarks']) && $entry['remarks'] !== '' ? mb_substr((string) $entry['remarks'], 0, 255) : null,
                'marked_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows) {
            DB::transaction(fn () => Attendance::query()->upsert(
                $rows,
                ['date', 'attendee_type', 'attendee_id'],
                ['campus_id', 'class_id', 'status', 'remarks', 'marked_by', 'updated_at']
            ));
        }

        return count($rows);
    }

    /**
     * Month grid: one row per person with a status per day and totals.
     *
     * @return array{days: int, rows: Collection<int, array{id: int, name: string, sub: string, days: array<int, ?string>, totals: array<string, int>}>}
     */
    public function monthly(string $type, ?int $classId, string $month, ?int $campusId): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth();
        $days = (int) $start->daysInMonth;

        $people = $this->people($type, $classId, $campusId);

        $records = Attendance::query()
            ->where('attendee_type', $type)
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->whereIn('attendee_id', $people->pluck('id'))
            ->get(['attendee_id', 'date', 'status'])
            ->groupBy('attendee_id');

        $rows = $people->map(function (array $p) use ($records, $days) {
            $byDay = array_fill(1, $days, null);
            $totals = array_fill_keys(Attendance::STATUSES, 0);

            foreach ($records->get($p['id'], collect()) as $r) {
                $byDay[(int) $r->date->format('j')] = $r->status;
                $totals[$r->status]++;
            }

            return $p + ['days' => $byDay, 'totals' => $totals];
        })->values();

        return ['days' => $days, 'rows' => $rows];
    }

    /**
     * Number of students marked present (or late) today.
     */
    public function presentToday(?int $campusId): int
    {
        return Attendance::query()
            ->where('attendee_type', Attendance::TYPE_STUDENT)
            ->whereDate('date', now()->toDateString())
            ->whereIn('status', ['present', 'late'])
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->count();
    }
}
