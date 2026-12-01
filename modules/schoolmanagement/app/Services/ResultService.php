<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\SchoolManagement\Models\Exam;
use Modules\SchoolManagement\Models\ExamMark;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Models\Subject;

class ResultService
{
    /**
     * @return Collection<int, Subject>
     */
    public function subjects(Exam $exam): Collection
    {
        return Subject::query()->where('class_id', $exam->class_id)->orderBy('sort_order')->orderBy('name')->get();
    }

    /**
     * Students sitting the exam: enrolled students of the exam's class.
     *
     * @return Collection<int, Student>
     */
    public function students(Exam $exam): Collection
    {
        return Student::query()
            ->where('class_id', $exam->class_id)
            ->where('enrollment_status', 'enrolled')
            ->when($exam->campus_id, fn ($q) => $q->where('campus_id', $exam->campus_id))
            ->orderBy('student_name')
            ->get(['id', 'student_name', 'father_name', 'admission_no', 'class_id', 'campus_id']);
    }

    /**
     * Saved marks keyed "studentId:subjectId".
     *
     * @return Collection<string, ExamMark>
     */
    public function marksMap(Exam $exam): Collection
    {
        return $exam->marks()->get()->keyBy(fn (ExamMark $m) => $m->student_id . ':' . $m->subject_id);
    }

    /**
     * Save the marks grid. Each cell is a number, empty (not entered yet), or "A" for absent.
     *
     * @param  array<int|string, array<int|string, ?string>>  $marks  [studentId][subjectId] => value
     */
    public function saveMarks(Exam $exam, array $marks): int
    {
        $students = $this->students($exam)->pluck('id')->flip();
        $subjects = $this->subjects($exam)->keyBy('id');
        $saved = 0;

        DB::transaction(function () use ($exam, $marks, $students, $subjects, &$saved) {
            foreach ($marks as $studentId => $row) {
                if (! $students->has((int) $studentId) || ! is_array($row)) {
                    continue;
                }

                foreach ($row as $subjectId => $value) {
                    $subject = $subjects->get((int) $subjectId);
                    if (! $subject) {
                        continue;
                    }

                    $value = trim((string) $value);
                    $key = ['exam_id' => $exam->id, 'student_id' => (int) $studentId, 'subject_id' => $subject->id];

                    if ($value === '') {
                        ExamMark::query()->where($key)->delete();

                        continue;
                    }

                    $absent = in_array(mb_strtolower($value), ['a', 'غ'], true);
                    $obtained = $absent ? null : min((float) $value, (float) $subject->total_marks);

                    ExamMark::query()->updateOrCreate($key, [
                        'obtained_marks' => $obtained === null ? null : max(0, $obtained),
                        'is_absent' => $absent,
                    ]);
                    $saved++;
                }
            }
        });

        return $saved;
    }

    /**
     * Full result: per-student totals, percentage, grade, pass/fail and position.
     * Position is by obtained total, highest first; equal totals share a position
     * (1, 2, 2, 4). Students who failed a subject get no position.
     *
     * @return array{subjects: Collection<int, Subject>, rows: Collection<int, array<string, mixed>>, max_total: int}
     */
    public function results(Exam $exam): array
    {
        $subjects = $this->subjects($exam);
        $marks = $this->marksMap($exam);
        $maxTotal = (int) $subjects->sum('total_marks');

        $rows = $this->students($exam)->map(function (Student $student) use ($subjects, $marks, $maxTotal) {
            $obtained = 0.0;
            $passed = $subjects->isNotEmpty();
            $complete = true;
            $cells = [];

            foreach ($subjects as $subject) {
                $mark = $marks->get($student->id . ':' . $subject->id);

                if (! $mark) {
                    $complete = false;
                    $passed = false;
                    $cells[$subject->id] = ['value' => null, 'absent' => false, 'failed' => false];

                    continue;
                }

                $value = $mark->is_absent ? 0.0 : (float) $mark->obtained_marks;
                $failed = $mark->is_absent || $value < $subject->pass_marks;
                $obtained += $value;
                $passed = $passed && ! $failed;
                $cells[$subject->id] = ['value' => $mark->is_absent ? null : $value, 'absent' => $mark->is_absent, 'failed' => $failed];
            }

            $percentage = $maxTotal > 0 ? round($obtained / $maxTotal * 100, 2) : 0.0;

            return [
                'student' => $student,
                'cells' => $cells,
                'obtained' => $obtained,
                'percentage' => $percentage,
                'passed' => $passed,
                'complete' => $complete,
                'grade' => $complete ? $this->grade($percentage, $passed) : null,
                'position' => null,
            ];
        });

        // Competition ranking among passed students.
        $ranked = $rows->filter(fn ($r) => $r['passed'])->sortByDesc('obtained')->values();
        $positions = [];
        $previous = null;
        foreach ($ranked as $i => $row) {
            $position = ($previous !== null && abs($row['obtained'] - $previous['obtained']) < 0.001) ? $previous['position'] : $i + 1;
            $positions[$row['student']->id] = $position;
            $previous = ['obtained' => $row['obtained'], 'position' => $position];
        }

        $rows = $rows->map(function ($row) use ($positions) {
            $row['position'] = $positions[$row['student']->id] ?? null;

            return $row;
        })->sortBy([
            fn ($a, $b) => ($a['position'] ?? PHP_INT_MAX) <=> ($b['position'] ?? PHP_INT_MAX),
            fn ($a, $b) => $b['obtained'] <=> $a['obtained'],
        ])->values();

        return ['subjects' => $subjects, 'rows' => $rows, 'max_total' => $maxTotal];
    }

    public function grade(float $percentage, bool $passed): string
    {
        $failGrade = (string) config('schoolmanagement.fail_grade', 'راسب');
        if (! $passed) {
            return $failGrade;
        }

        foreach ((array) config('schoolmanagement.grades', []) as $band) {
            if ($percentage >= (float) $band['min']) {
                return (string) $band['label'];
            }
        }

        return $failGrade;
    }
}
