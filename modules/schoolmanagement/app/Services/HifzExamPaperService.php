<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\SchoolManagement\Models\HifzExam;

/**
 * Question papers of a hifz exam: one paper per category.
 *
 * The number of questions and their marks always come from the exam's setup;
 * only the question text is stored.
 */
class HifzExamPaperService
{
    public function __construct(private readonly HifzExamSetupService $setup)
    {
    }

    /**
     * One paper per category, in setup order.
     *
     * @return Collection<int, array{category_id: int, category: string, total: int, subjects: array<int, array<string, mixed>>}>
     */
    public function papers(HifzExam $exam): Collection
    {
        $structure = $this->setup->forExam($exam);
        $subjects = collect($structure['subjects'])->filter(fn ($s) => ! empty($s['in_paper']))->values();

        return collect($structure['categories'])->map(fn ($category) => [
            'category_id' => $category['id'],
            'category' => $category['from'] . '–' . $category['to'],
            'total' => (int) $subjects->sum('total'),
            'subjects' => $subjects->map(fn ($subject) => [
                'id' => $subject['id'],
                'name' => $subject['name'],
                'total' => $subject['total'],
                'questions' => collect(HifzExamSetupService::maxMarks($subject, $category['id']))
                    ->map(fn (int $max, int $i) => [
                        'marks' => $max,
                        'text' => (string) ($exam->paper[$category['id']][$subject['id']][$i] ?? ''),
                    ])->all(),
            ])->all(),
        ]);
    }

    /**
     * Save the question text of one category; the other papers stay as they are.
     *
     * @param  array<int|string, array<int, ?string>>  $questions  subject id => texts
     */
    public function save(HifzExam $exam, int $categoryId, array $questions): void
    {
        DB::transaction(function () use ($exam, $categoryId, $questions) {
            $exam = HifzExam::query()->lockForUpdate()->findOrFail($exam->id);
            $current = $this->papers($exam)->firstWhere('category_id', $categoryId);
            abort_unless($current !== null, 404);

            $texts = [];
            foreach ($current['subjects'] as $subject) {
                foreach (array_keys($subject['questions']) as $i) {
                    $texts[$subject['id']][$i] = trim((string) ($questions[$subject['id']][$i] ?? ''));
                }
            }

            $paper = $exam->paper ?? [];
            $paper[$categoryId] = $texts;
            $exam->update(['paper' => $paper]);
        });
    }
}
