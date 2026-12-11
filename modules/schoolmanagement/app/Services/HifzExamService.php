<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\SchoolManagement\Models\Attendance;
use Modules\SchoolManagement\Models\HifzExam;
use Modules\SchoolManagement\Models\HifzExamEntry;
use Modules\SchoolManagement\Models\HifzExamSubject;
use Modules\SchoolManagement\Models\SchoolClass;
use Modules\SchoolManagement\Models\Student;

/**
 * Marks entry and results of the hifz exam.
 */
class HifzExamService
{
    public function __construct(
        private readonly HifzExamSetupService $setup,
        private readonly ResultService $grades
    ) {
    }

    /**
     * Every student of the exam with paras, category, marks and totals.
     *
     * @param  int[]|null  $studentIds  only these students
     * @return Collection<int, array<string, mixed>>
     */
    public function roster(HifzExam $exam, ?int $campusId, ?array $studentIds = null): Collection
    {
        $structure = $this->setup->forExam($exam);
        $classNames = SchoolClass::query()->pluck('name', 'id');
        $entries = $exam->entries()
            ->when($studentIds !== null, fn ($q) => $q->whereIn('student_id', $studentIds))
            ->get()
            ->keyBy('student_id');

        return $this->studentQuery($exam, $campusId)
            // Students who left later still belong to the exams they sat.
            ->where(fn ($q) => $q->where('enrollment_status', 'enrolled')
                ->orWhereIn('id', $entries->filter(fn ($e) => $e->marks || $e->is_absent)->keys()))
            ->when($studentIds !== null, fn ($q) => $q->whereKey($studentIds))
            ->orderBy('class_id')
            ->orderBy('student_name')
            ->get(['id', 'student_name', 'father_name', 'admission_no', 'class_id', 'para_quantity'])
            ->toBase()
            ->map(fn (Student $s) => $this->row($s, $entries->get($s->id), $structure, $classNames));
    }

    /**
     * Save what changed for one student. Subjects not sent stay as they are, so
     * two teachers can mark different subjects of the same student.
     *
     * @param  array{paras?: ?float, is_absent?: bool, marks?: array<int|string, array<int, mixed>>}  $data
     * @return array<string, mixed> the student's fresh roster row
     */
    public function saveRow(HifzExam $exam, int $studentId, array $data, ?int $campusId, ?int $userId): array
    {
        $this->storeRow($exam, $studentId, $data, $campusId, $userId);

        return $this->roster($exam->refresh(), $campusId, [$studentId])->firstOrFail();
    }

    /**
     * Fill the empty marks of an attendance or previous-exam subject.
     *
     * @return int students filled
     */
    public function autofill(HifzExam $exam, int $subjectId, ?int $campusId, ?int $userId): int
    {
        $subject = collect($this->setup->forExam($exam)['subjects'])->firstWhere('id', $subjectId);
        abort_unless($subject !== null, 404);

        $rows = $this->roster($exam, $campusId)
            ->filter(fn ($r) => $r['category_id'] && ! $r['is_absent'] && $r['subjects'][$subjectId]['marks'] === []);
        $percentages = match ($subject['source']) {
            HifzExamSubject::SOURCE_ATTENDANCE => $this->attendancePercentages($exam, $rows->pluck('id')),
            HifzExamSubject::SOURCE_PREVIOUS_EXAM => $this->previousPercentages($exam, $campusId),
            default => collect(),
        };

        return DB::transaction(function () use ($rows, $percentages, $subject, $exam, $campusId, $userId) {
            $filled = 0;
            foreach ($rows as $row) {
                if (! $percentages->has($row['id'])) {
                    continue;
                }
                $obtained = (int) round($subject['total'] * $percentages->get($row['id']) / 100);
                $questions = count(HifzExamSetupService::maxMarks($subject, $row['category_id']));
                $this->storeRow($exam, $row['id'], [
                    'marks' => [$subject['id'] => HifzExamSetupService::split($obtained, $questions)],
                ], $campusId, $userId);
                $filled++;
            }

            return $filled;
        });
    }

    /**
     * Use the present setup for an exam that already has marks. Marks that no
     * longer fit (subject removed, other number of questions, lower total) go.
     */
    public function applyCurrentSetup(HifzExam $exam): void
    {
        DB::transaction(function () use ($exam) {
            $structure = $this->setup->current();
            $exam->update(['structure' => $structure]);

            $exam->entries()->whereNotNull('marks')->get()->each(function (HifzExamEntry $entry) use ($structure) {
                $category = HifzExamSetupService::categoryFor($entry->paras, $structure['categories']);
                $entry->update(['marks' => $this->fitting($entry->marks ?? [], $structure['subjects'], $category['id'] ?? null) ?: null]);
            });
        });
    }

    public function usesOldSetup(HifzExam $exam): bool
    {
        // Loose comparison: MySQL may return JSON keys in another order.
        return $exam->structure !== null && $exam->structure != $this->setup->current();
    }

    /**
     * Rows with grade and position, best first. Only complete results are ranked.
     *
     * @param  Collection<int, array<string, mixed>>  $roster
     * @return Collection<int, array<string, mixed>>
     */
    public function ranked(Collection $roster): Collection
    {
        $position = 0;
        $seen = 0;
        $last = null;

        return $roster
            ->sortBy([['complete', 'desc'], ['obtained', 'desc'], ['name', 'asc']])
            ->values()
            ->map(function (array $row) use (&$position, &$seen, &$last) {
                $row['position'] = null;
                $row['grade'] = null;
                if ($row['complete']) {
                    $seen++;
                    if ($row['obtained'] !== $last) {
                        $position = $seen;
                        $last = $row['obtained'];
                    }
                    $row['position'] = $position;
                    $row['grade'] = $this->grades->grade($row['percentage'], true);
                }

                return $row;
            });
    }

    /**
     * Average percentage and the top three of every subject, for each class or
     * each category. The "total" column covers the whole exam.
     *
     * @param  Collection<int, array<string, mixed>>  $roster
     * @param  array<string, mixed>  $structure
     * @param  'class'|'category'  $by
     * @return array<int, array<string, mixed>>
     */
    public function report(Collection $roster, array $structure, string $by): array
    {
        $columns = [...array_column($structure['subjects'], 'id'), 'total'];
        $groups = $roster->filter(fn ($r) => $r[$by . '_id'] !== null)->groupBy($by . '_id');

        // Categories keep their setup order, smallest range first.
        $order = $by === 'category' ? array_column($structure['categories'], 'id') : $groups->keys()->all();

        return collect($order)
            ->filter(fn ($id) => $groups->has($id))
            ->map(fn ($id) => [
                'id' => $id,
                'label' => $groups[$id]->first()[$by],
                'students' => $groups[$id]->count(),
                'cells' => collect($columns)->mapWithKeys(fn ($c) => [$c => $this->reportCell($groups[$id], $c)])->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{average: ?float, marked: int, top: array<int, array<string, mixed>>, more: int}
     */
    private function reportCell(Collection $rows, int|string $column): array
    {
        $results = $rows
            ->filter(fn ($r) => ! $r['is_absent'])
            ->map(function ($r) use ($column) {
                $cell = $column === 'total' ? $r : $r['subjects'][$column];

                return [
                    'name' => $r['name'],
                    'obtained' => $column === 'total' && ! $r['complete'] ? null : $cell['obtained'],
                    'percentage' => $cell['percentage'],
                    'overall' => $r['obtained'],
                ];
            })
            ->filter(fn ($r) => $r['obtained'] !== null)
            // Equal marks in a subject: the better overall result comes first.
            ->sortBy([['obtained', 'desc'], ['overall', 'desc'], ['name', 'asc']])
            ->values();

        $third = $results->get(2);

        return [
            'average' => $results->isEmpty() ? null : round((float) $results->avg('percentage'), 1),
            'marked' => $results->count(),
            'top' => $results->take(3)->map(fn ($r) => ['name' => $r['name'], 'obtained' => $r['obtained'], 'percentage' => $r['percentage']])->all(),
            // Students level with third place who do not fit in the three.
            'more' => $results->slice(3)
                ->filter(fn ($r) => $r['obtained'] === $third['obtained'] && $r['overall'] === $third['overall'])
                ->count(),
        ];
    }

    /**
     * @param  array{paras?: ?float, is_absent?: bool, marks?: array<int|string, array<int, mixed>>}  $data
     */
    private function storeRow(HifzExam $exam, int $studentId, array $data, ?int $campusId, ?int $userId): void
    {
        DB::transaction(function () use ($exam, $studentId, $data, $campusId, $userId) {
            // Saves of one exam run one after another, so no mark is lost.
            $exam = HifzExam::query()->lockForUpdate()->findOrFail($exam->id);
            $student = $this->studentQuery($exam, $campusId)->findOrFail($studentId);
            $structure = $this->setup->forExam($exam);

            $entry = $exam->entries()->firstOrNew(['student_id' => $student->id]);
            $entry->class_id ??= $student->class_id;
            $entry->updated_by = $userId;

            if (array_key_exists('paras', $data)) {
                $entry->paras = $data['paras'];
                // An old exam must not overwrite what the student has reached since.
                if (! HifzExam::query()->whereDate('exam_date', '>', $exam->exam_date->toDateString())->exists()) {
                    $student->update(['para_quantity' => $data['paras']]);
                }
            } elseif ($entry->paras === null && $student->para_quantity !== null) {
                $entry->paras = (float) $student->para_quantity;
            }

            if (array_key_exists('is_absent', $data)) {
                $entry->is_absent = $data['is_absent'];
            }

            $category = HifzExamSetupService::categoryFor($entry->paras, $structure['categories']);
            $marks = $entry->marks ?? [];
            if (! empty($data['marks'])) {
                if ($category === null) {
                    throw ValidationException::withMessages(['paras' => bi('Enter the paras first; no category matches this student.')]);
                }
                $marks = $this->mergeMarks($marks, $data['marks'], $structure['subjects'], $category['id']);
            }

            // A new category can have a different number of questions.
            $entry->marks = $this->fitting($marks, $structure['subjects'], $category['id'] ?? null) ?: null;
            $entry->save();

            if ($entry->marks && $exam->structure === null) {
                $exam->update(['structure' => $structure]);
            }
        });
    }

    /**
     * @param  array<string, mixed>  $structure
     * @param  Collection<int, string>  $classNames
     * @return array<string, mixed>
     */
    private function row(Student $student, ?HifzExamEntry $entry, array $structure, Collection $classNames): array
    {
        $paras = $entry?->paras ?? ($student->para_quantity === null ? null : (float) $student->para_quantity);
        $category = HifzExamSetupService::categoryFor($paras, $structure['categories']);
        $absent = (bool) $entry?->is_absent;
        $classId = $entry?->class_id ?? $student->class_id;

        $subjects = [];
        $obtained = 0.0;
        $complete = $category !== null && ! $absent && $structure['subjects'] !== [];
        foreach ($structure['subjects'] as $subject) {
            $marks = $entry?->marks[$subject['id']] ?? [];
            $sum = $marks !== [] && ! in_array(null, $marks, true) ? round((float) array_sum($marks), 2) : null;
            $complete = $complete && $sum !== null;
            $obtained += (float) array_sum($marks);
            $subjects[$subject['id']] = [
                'marks' => $marks,
                'obtained' => $sum,
                'percentage' => $sum === null ? null : round($sum / max(1, $subject['total']) * 100, 1),
            ];
        }
        $total = array_sum(array_column($structure['subjects'], 'total'));

        return [
            'id' => $student->id,
            'name' => $student->student_name,
            'father' => $student->father_name,
            'admission_no' => $student->admission_no,
            'class_id' => $classId,
            'class' => $classNames->get($classId),
            'paras' => $paras,
            'category_id' => $category['id'] ?? null,
            'category' => $category ? $category['from'] . '–' . $category['to'] : null,
            'is_absent' => $absent,
            'subjects' => $subjects,
            'obtained' => round($obtained, 2),
            'percentage' => $total > 0 ? round($obtained / $total * 100, 1) : 0.0,
            'complete' => $complete,
        ];
    }

    /**
     * @param  array<int|string, mixed>  $current
     * @param  array<int|string, array<int, mixed>>  $incoming
     * @param  array<int, array<string, mixed>>  $subjects
     * @return array<int, array<int, float|null>>
     */
    private function mergeMarks(array $current, array $incoming, array $subjects, int $categoryId): array
    {
        $subjects = collect($subjects)->keyBy('id');

        foreach ($incoming as $subjectId => $values) {
            $subject = $subjects->get((int) $subjectId);
            if (! $subject) {
                continue;
            }

            $row = [];
            foreach (HifzExamSetupService::maxMarks($subject, $categoryId) as $i => $max) {
                $value = $values[$i] ?? null;
                $value = $value === null || $value === '' ? null : (float) $value;
                if ($value !== null && $value > $max) {
                    throw ValidationException::withMessages(['marks' => $subject['name'] . ': ' . bi('Marks cannot be more than') . ' ' . $max]);
                }
                $row[] = $value;
            }
            $current[$subject['id']] = $row;
        }

        return $current;
    }

    /**
     * Keep only marks that match the category's questions and have a value.
     *
     * @param  array<int|string, array<int, float|null>>  $marks
     * @param  array<int, array<string, mixed>>  $subjects
     * @return array<int, array<int, float|null>>
     */
    private function fitting(array $marks, array $subjects, ?int $categoryId): array
    {
        $kept = [];
        foreach ($subjects as $subject) {
            $values = $marks[$subject['id']] ?? null;
            if ($categoryId === null || $values === null || array_filter($values, fn ($v) => $v !== null) === []) {
                continue;
            }
            $max = HifzExamSetupService::maxMarks($subject, $categoryId);
            if (count($max) === count($values) && collect($values)->every(fn ($v, $i) => $v === null || $v <= $max[$i])) {
                $kept[$subject['id']] = $values;
            }
        }

        return $kept;
    }

    /**
     * Present or late days as a percentage of all marked days since the
     * previous exam (or the start of the year when there is none).
     *
     * @param  Collection<int, int>  $studentIds
     * @return Collection<int, float>
     */
    private function attendancePercentages(HifzExam $exam, Collection $studentIds): Collection
    {
        $from = $this->previousExam($exam)?->exam_date->copy()->addDay() ?? $exam->exam_date->copy()->startOfYear();

        return Attendance::query()
            ->where('attendee_type', Attendance::TYPE_STUDENT)
            ->whereIn('attendee_id', $studentIds)
            ->whereDate('date', '>=', $from->toDateString())
            ->whereDate('date', '<=', $exam->exam_date->toDateString())
            ->get(['attendee_id', 'status'])
            ->toBase()
            ->groupBy('attendee_id')
            ->map(fn (Collection $days) => $days->whereIn('status', ['present', 'late'])->count() / $days->count() * 100);
    }

    /**
     * @return Collection<int, float>
     */
    private function previousPercentages(HifzExam $exam, ?int $campusId): Collection
    {
        $previous = $this->previousExam($exam);

        return $previous
            ? $this->roster($previous, $campusId)->where('complete', true)->pluck('percentage', 'id')
            : collect();
    }

    private function previousExam(HifzExam $exam): ?HifzExam
    {
        return HifzExam::query()
            ->whereDate('exam_date', '<', $exam->exam_date->toDateString())
            ->when($exam->campus_id, fn ($q) => $q->where(fn ($q) => $q->whereNull('campus_id')->orWhere('campus_id', $exam->campus_id)))
            ->orderByDesc('exam_date')
            ->orderByDesc('id')
            ->first();
    }

    private function studentQuery(HifzExam $exam, ?int $campusId): Builder
    {
        return Student::query()
            ->when($exam->campus_id, fn ($q) => $q->where('campus_id', $exam->campus_id))
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId));
    }
}
