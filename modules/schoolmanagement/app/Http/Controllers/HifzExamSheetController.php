<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Models\HifzExam;
use Modules\SchoolManagement\Services\HifzExamPaperService;
use Modules\SchoolManagement\Services\HifzExamService;
use Modules\SchoolManagement\Services\HifzExamSetupService;
use Modules\SchoolManagement\Services\SchoolScopeService;

/**
 * Blank sheets to print before a hifz exam: the examiner's sheet, the class
 * teacher's entry sheet, the seating list and the category overview.
 */
class HifzExamSheetController extends SchoolManagementController
{
    public function __construct(
        private readonly HifzExamService $exams,
        private readonly HifzExamPaperService $papers,
        private readonly HifzExamSetupService $setup
    ) {
    }

    public function show(Request $request, int $exam, string $type): View
    {
        $user = auth()->user();
        // The examiner's sheet carries the questions, so only exam managers open it.
        abort_unless($user->can('school_exam.manage') || ($type !== 'exam' && $user->can('school_exam.marks')), 403);

        $campusId = SchoolScopeService::getUserCampusId($user);
        $model = HifzExam::query()
            ->with('campus:id,name')
            ->when($campusId, fn ($q) => $q->where(fn ($q) => $q->whereNull('campus_id')->orWhere('campus_id', $campusId)))
            ->findOrFail($exam);

        $classId = $request->integer('class_id') ?: null;
        $categoryId = $request->integer('category_id') ?: null;
        $rows = $this->exams->roster($model, $campusId)
            ->when($classId, fn ($r) => $r->where('class_id', $classId))
            ->when($categoryId, fn ($r) => $r->where('category_id', $categoryId));

        $blank = $request->boolean('blank');
        $byCategory = $rows->groupBy('category_id');
        $papers = $this->papers->papers($model)
            ->when($categoryId, fn ($p) => $p->where('category_id', $categoryId))
            // A blank sheet has four empty places for students whose name is written by hand.
            ->map(fn ($paper) => $paper + ['students' => $blank ? collect([null, null, null, null]) : $byCategory->get($paper['category_id'], collect())])
            ->when($type !== 'overview', fn ($p) => $p->filter(fn ($paper) => $paper['students']->isNotEmpty()))
            ->values();

        return view('schoolmanagement::pages.hifz-exams.sheets.' . $type, [
            'exam' => $model,
            'blank' => $blank,
            'papers' => $papers,
            'classes' => $rows->groupBy('class_id'),
            'teacherSubjects' => collect($this->setup->forExam($model)['subjects'])->reject(fn ($s) => ! empty($s['in_paper']))->values(),
            'withoutParas' => $categoryId ? 0 : $rows->whereNull('category_id')->count(),
            'letterhead' => HifzExamSetupService::letterhead($model->campus?->name ?? $rows->first()['campus'] ?? null),
        ]);
    }
}
