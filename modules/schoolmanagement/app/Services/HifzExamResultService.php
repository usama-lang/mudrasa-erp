<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Illuminate\Support\Collection;
use Modules\SchoolManagement\Models\HifzExam;

/**
 * Grades, positions, averages and top three of a hifz exam. Nothing is stored:
 * everything follows from the marks.
 */
class HifzExamResultService
{
    /** Values of the "state" filter. */
    public const STATES = ['passed', 'failed', 'missing', 'full_attendance', 'gardan'];

    public function __construct(
        private readonly HifzExamService $exams,
        private readonly HifzExamSetupService $setup
    ) {
    }

    /**
     * Rows with grade, pass/fail and class, category and overall position, best first.
     *
     * Everyone in the exam is ranked first and the rows are filtered afterwards,
     * so a position never changes with a filter or with who is looking.
     *
     * @param  array{class_id?: ?int, category_id?: ?int, para_from?: ?float, para_to?: ?float, state?: ?string, student_id?: ?int}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    public function results(HifzExam $exam, ?int $campusId, array $filters = []): Collection
    {
        $rows = $this->exams->roster($exam, null)->map(function (array $row) {
            $row['grade'] = $row['complete'] ? $this->grade($row['percentage']) : null;
            $row['passed'] = $row['complete'] && $row['grade'] !== config('schoolmanagement.hifz_exam.fail_grade');

            return $row;
        });

        $overall = $this->rank($rows);
        $class = $rows->groupBy('class_id')->map(fn ($group) => $this->rank($group));
        $category = $rows->whereNotNull('category_id')->groupBy('category_id')->map(fn ($group) => $this->rank($group));

        $rows = $rows->map(fn (array $row) => $row + [
            'class_position' => $class[$row['class_id']][$row['id']] ?? null,
            'category_position' => $category[$row['category_id']][$row['id']] ?? null,
            'overall_position' => $overall[$row['id']] ?? null,
        ]);

        return $this->filter($rows, $this->setup->forExam($exam), ['campus_id' => $campusId] + $filters)
            ->sortBy([['complete', 'desc'], ['obtained', 'desc'], ['name', 'asc']])
            ->values();
    }

    public function grade(float $percentage): string
    {
        foreach (config('schoolmanagement.hifz_exam.grades') as $minimum => $grade) {
            if ($percentage >= $minimum) {
                return (string) $grade;
            }
        }

        return (string) config('schoolmanagement.hifz_exam.fail_grade');
    }

    /**
     * Equal totals share a position and the next total gets the next number:
     * 140, 140, 130 is 1, 1, 2. Students without a complete result get none.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array<int, int> student id => position
     */
    public function rank(Collection $rows): array
    {
        $positions = [];
        $position = 0;
        $last = null;

        foreach ($rows->where('complete', true)->sortByDesc('obtained') as $row) {
            if ($row['obtained'] !== $last) {
                $position++;
                $last = $row['obtained'];
            }
            $positions[$row['id']] = $position;
        }

        return $positions;
    }

    /**
     * Counts and averages of any group. Averages divide by every student of the
     * group, so a student without marks counts as 0; the pass percentage divides
     * by those who appeared.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $structure
     * @return array<string, mixed>
     */
    public function summary(Collection $rows, array $structure): array
    {
        $count = $rows->count();
        $appeared = $rows->where('complete', true)->count();
        $passed = $rows->where('passed', true)->count();
        $percent = fn (float $part, float $whole) => $whole > 0 ? round($part / $whole * 100, 2) : 0.0;

        $averages = [];
        $averageSum = 0.0;
        $averageMax = 0;
        foreach ($structure['subjects'] as $subject) {
            $sum = (float) $rows->sum(fn ($r) => array_sum($r['subjects'][$subject['id']]['marks']));
            $averages[$subject['id']] = $percent($sum, $count * $subject['total']);
            if (! empty($subject['in_average'])) {
                $averageSum += $sum;
                $averageMax += $subject['total'];
            }
        }

        return [
            'students' => $count,
            'appeared' => $appeared,
            'passed' => $passed,
            'failed' => $appeared - $passed,
            'pass_percentage' => $percent($passed, $appeared),
            'averages' => $averages,
            'overall_average' => $percent($averageSum, $count * $averageMax),
        ];
    }

    /**
     * One summary per class or category, with the top three of each subject.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $structure
     * @param  'class'|'category'  $by
     * @return array<int, array<string, mixed>>
     */
    public function groups(Collection $rows, array $structure, string $by): array
    {
        $columns = ['total', ...array_column($structure['subjects'], 'id')];
        $groups = $rows->whereNotNull($by . '_id')->groupBy($by . '_id');
        // Categories keep their setup order, smallest range first.
        $order = $by === 'category' ? array_column($structure['categories'], 'id') : $groups->keys()->sort()->all();

        return collect($order)
            ->filter(fn ($id) => $groups->has($id))
            ->map(fn ($id) => [
                'id' => $id,
                'label' => $groups[$id]->first()[$by],
                'top' => collect($columns)->mapWithKeys(fn ($c) => [$c => $this->topThree($groups[$id], $c)])->all(),
            ] + $this->summary($groups[$id], $structure))
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{names: array<int, array<string, mixed>>, more: int}
     */
    private function topThree(Collection $rows, int|string $column): array
    {
        $results = $rows
            ->where('is_absent', false)
            ->map(fn ($r) => [
                'name' => $r['name'],
                'obtained' => $column === 'total' ? ($r['complete'] ? $r['obtained'] : null) : $r['subjects'][$column]['obtained'],
                'percentage' => $column === 'total' ? $r['percentage'] : $r['subjects'][$column]['percentage'],
                'overall' => $r['obtained'],
            ])
            ->whereNotNull('obtained')
            // Equal marks in a subject: the better overall result is named first.
            ->sortBy([['obtained', 'desc'], ['overall', 'desc'], ['name', 'asc']])
            ->values();

        $names = [];
        foreach ($results->take(3) as $i => $result) {
            $tied = $i > 0 && $result['obtained'] === $names[$i - 1]['obtained'];
            $names[] = ['position' => $i === 0 ? 1 : $names[$i - 1]['position'] + ($tied ? 0 : 1)] + $result;
        }

        return [
            'names' => $names,
            // Students with the same marks as the last name who do not fit in the three.
            'more' => $names === [] ? 0 : $results->slice(3)->where('obtained', end($names)['obtained'])->count(),
        ];
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, mixed>  $structure
     * @param  array<string, mixed>  $f
     * @return Collection<int, array<string, mixed>>
     */
    private function filter(Collection $rows, array $structure, array $f): Collection
    {
        $attendance = collect($structure['subjects'])->firstWhere('source', 'attendance');

        return $rows
            ->when($f['campus_id'] ?? null, fn ($r, $v) => $r->where('campus_id', $v))
            ->when($f['student_id'] ?? null, fn ($r, $v) => $r->where('id', $v))
            ->when($f['class_id'] ?? null, fn ($r, $v) => $r->where('class_id', $v))
            ->when($f['category_id'] ?? null, fn ($r, $v) => $r->where('category_id', $v))
            ->when($f['para_from'] ?? null, fn ($r, $v) => $r->filter(fn ($x) => $x['paras'] !== null && $x['paras'] >= $v))
            ->when($f['para_to'] ?? null, fn ($r, $v) => $r->filter(fn ($x) => $x['paras'] !== null && $x['paras'] <= $v))
            ->when($f['state'] ?? null, fn ($r, $v) => $r->filter(fn ($x) => match ($v) {
                'passed' => $x['passed'],
                'failed' => $x['complete'] && ! $x['passed'],
                'missing' => ! $x['complete'],
                'full_attendance' => $attendance && $x['subjects'][$attendance['id']]['obtained'] === (float) $attendance['total'],
                'gardan' => $x['gardan'],
                default => true,
            }));
    }
}
