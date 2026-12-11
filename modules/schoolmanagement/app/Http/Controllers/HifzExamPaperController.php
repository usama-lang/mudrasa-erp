<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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
            'students' => $rows->whereNotNull('category_id')->map(fn ($r) => ['class_id' => $r['class_id'], 'category_id' => $r['category_id']])->values(),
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

    /**
     * Blank papers, or with ?students=1 one named paper per student.
     */
    public function print(Request $request, int $exam): View
    {
        $model = $this->exam($exam);
        $categoryId = $request->integer('category_id') ?: null;
        $classId = $request->integer('class_id') ?: null;
        $papers = $this->papers->papers($model)
            ->when($categoryId, fn ($p) => $p->where('category_id', $categoryId))
            ->keyBy('category_id');

        $sheets = $request->boolean('students')
            ? $this->exams->roster($model, $this->campusId())
                ->when($classId, fn ($rows) => $rows->where('class_id', $classId))
                ->filter(fn ($r) => $papers->has($r['category_id']))
                ->map(fn ($r) => ['student' => $r, 'paper' => $papers[$r['category_id']]])
            : $papers->map(fn ($p) => ['student' => null, 'paper' => $p]);

        return view('schoolmanagement::pages.hifz-exams.print-paper', ['exam' => $model, 'sheets' => $sheets->values()]);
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
