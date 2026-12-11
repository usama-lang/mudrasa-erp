<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Modules\SchoolManagement\Http\Requests\SaveHifzExamPaperRequest;
use Modules\SchoolManagement\Models\HifzExam;
use Modules\SchoolManagement\Services\HifzExamPaperService;
use Modules\SchoolManagement\Services\HifzExamService;
use Modules\SchoolManagement\Services\SchoolScopeService;

/**
 * Question papers of a hifz exam. Only exam managers see them, so questions
 * stay private until they are printed.
 */
class HifzExamPaperController extends SchoolManagementController
{
    public function __construct(
        private readonly HifzExamPaperService $papers,
        private readonly HifzExamService $exams
    ) {
    }

    public function edit(int $exam): Renderable
    {
        $model = $this->exam($exam);
        $rows = $this->exams->roster($model, $this->campusId());

        $this->setBreadcrumbTitle(bi('Question Paper') . ' — ' . $model->name)
            ->setBreadcrumbIcon('lucide:file-question')
            ->addBreadcrumbItem(bi('Hifz Exams'), route('school.hifz-exams.index'));

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.hifz-exams.paper', [
            'exam' => $model,
            'papers' => $this->papers->papers($model),
            'classes' => $rows->pluck('class', 'class_id')->filter(),
            'withoutParas' => $rows->whereNull('category_id')->count(),
            'canEdit' => $this->canEdit($model),
        ]);
    }

    public function update(SaveHifzExamPaperRequest $request, int $exam): JsonResponse
    {
        $model = $this->exam($exam);
        // A paper of both campuses is written by Admin only.
        abort_unless($this->canEdit($model), 403);

        $data = $request->validated();
        $this->papers->save($model, (int) $data['category_id'], $data['questions']);

        return response()->json(['success' => true]);
    }

    private function campusId(): ?int
    {
        return SchoolScopeService::getUserCampusId(auth()->user());
    }

    private function canEdit(HifzExam $exam): bool
    {
        $campusId = $this->campusId();

        return $campusId === null || $exam->campus_id === $campusId;
    }

    private function exam(int $id): HifzExam
    {
        abort_unless(auth()->user()->can('school_exam.manage'), 403);
        $campusId = $this->campusId();

        return HifzExam::query()
            ->with('campus:id,name')
            ->when($campusId, fn ($q) => $q->where(fn ($q) => $q->whereNull('campus_id')->orWhere('campus_id', $campusId)))
            ->findOrFail($id);
    }
}
