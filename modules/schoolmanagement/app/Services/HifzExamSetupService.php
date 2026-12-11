<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Illuminate\Support\Facades\DB;
use Modules\SchoolManagement\Models\HifzExam;
use Modules\SchoolManagement\Models\HifzExamCategory;
use Modules\SchoolManagement\Models\HifzExamSubject;

/**
 * Categories, subjects and questions of the hifz exam.
 *
 * A "structure" is the plain array form used everywhere else:
 *   categories: [{id, from, to}]
 *   subjects:   [{id, name, total, source, in_paper, in_average, questions: {categoryId: count}}]
 */
class HifzExamSetupService
{
    /**
     * The setup as it is now.
     *
     * @return array{categories: array<int, array<string, mixed>>, subjects: array<int, array<string, mixed>>}
     */
    public function current(): array
    {
        $categories = HifzExamCategory::query()->orderBy('to_para')->orderByDesc('from_para')->get();
        $ids = $categories->modelKeys();

        return [
            'categories' => $categories->map(fn (HifzExamCategory $c) => [
                'id' => $c->id, 'from' => $c->from_para, 'to' => $c->to_para,
            ])->all(),
            'subjects' => HifzExamSubject::query()->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (HifzExamSubject $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'total' => $s->total_marks,
                    'source' => $s->source,
                    'in_paper' => $s->in_paper,
                    'in_average' => $s->in_average,
                    'questions' => collect($s->questions ?? [])->only($ids)->map(fn ($n) => (int) $n)->all(),
                ])->all(),
        ];
    }

    /**
     * The setup an exam uses: frozen once marks exist, so later changes to the
     * setup never alter an old result.
     *
     * @return array{categories: array<int, array<string, mixed>>, subjects: array<int, array<string, mixed>>}
     */
    public function forExam(HifzExam $exam): array
    {
        return $exam->structure ?? $this->current();
    }

    /**
     * Save the whole setup screen. Rows missing from the input are removed.
     *
     * @param  array{categories: array<int, array<string, mixed>>, subjects: array<int, array<string, mixed>>}  $data
     */
    public function save(array $data): void
    {
        DB::transaction(function () use ($data) {
            $ids = [];
            foreach ($data['categories'] as $row) {
                $category = HifzExamCategory::query()->findOrNew($row['id'] ?? null);
                $category->fill(['from_para' => $row['from'], 'to_para' => $row['to']])->save();
                $ids[(string) $row['key']] = $category->id;
            }
            HifzExamCategory::query()->whereKeyNot(array_values($ids))->delete();

            $kept = [];
            foreach (array_values($data['subjects']) as $i => $row) {
                $questions = [];
                foreach ($row['questions'] ?? [] as $key => $count) {
                    if (isset($ids[(string) $key]) && (int) $count > 1) {
                        $questions[$ids[(string) $key]] = (int) $count;
                    }
                }

                $subject = HifzExamSubject::query()->findOrNew($row['id'] ?? null);
                $subject->fill([
                    'name' => $row['name'],
                    'total_marks' => $row['total'],
                    'source' => $row['source'],
                    'in_paper' => (bool) ($row['in_paper'] ?? false),
                    'in_average' => (bool) ($row['in_average'] ?? false),
                    'questions' => $questions ?: null,
                    'sort_order' => $i + 1,
                ])->save();
                $kept[] = $subject->id;
            }
            HifzExamSubject::query()->whereKeyNot($kept)->delete();
        });
    }

    /**
     * Banner and address for cards and sheets of a campus.
     *
     * @return array{banner: string, address: string}
     */
    public static function letterhead(?string $campus): array
    {
        $all = config('schoolmanagement.hifz_exam.letterheads');

        return $all[$campus] ?? $all[config('schoolmanagement.hifz_exam.default_letterhead')];
    }

    /**
     * Share a total between questions in whole marks, the larger shares first:
     * 50 over 3 questions is 17, 17, 16.
     *
     * @return int[]
     */
    public static function split(int $total, int $questions): array
    {
        $questions = max(1, $questions);
        $base = intdiv($total, $questions);
        $extra = $total % $questions;

        return array_map(fn (int $i) => $base + ($i < $extra ? 1 : 0), range(0, $questions - 1));
    }

    /**
     * The smallest range that covers the student's paras: with 1–13 and 1–20,
     * 10 paras sit in 1–13 and 15 paras in 1–20.
     *
     * @param  array<int, array<string, mixed>>  $categories
     * @return array<string, mixed>|null
     */
    public static function categoryFor(?float $paras, array $categories): ?array
    {
        if ($paras === null || $paras <= 0) {
            return null;
        }

        return collect($categories)
            ->filter(fn ($c) => max($paras, 1) >= $c['from'] && $paras <= $c['to'])
            ->sortBy([['to', 'asc'], ['from', 'desc']])
            ->first();
    }

    /**
     * Highest mark of each question of a subject in a category.
     *
     * @param  array<string, mixed>  $subject
     * @return int[]
     */
    public static function maxMarks(array $subject, int $categoryId): array
    {
        return self::split((int) $subject['total'], (int) ($subject['questions'][$categoryId] ?? 1));
    }
}
