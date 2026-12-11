<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Http\Requests\SaveHifzExamRowRequest;
use Modules\SchoolManagement\Http\Requests\StoreHifzExamRequest;
use Modules\SchoolManagement\Models\Campus;
use Modules\SchoolManagement\Models\HifzExam;
use Modules\SchoolManagement\Services\HifzExamService;
use Modules\SchoolManagement\Services\HifzExamSetupService;
use Modules\SchoolManagement\Services\SchoolScopeService;

/**
 * Hifz exams: list, marks entry and results. Every write answers in JSON.
 */
class HifzExamController extends SchoolManagementController
{
    public function __construct(
        private readonly HifzExamService $exams,
        private readonly HifzExamSetupService $setup
    ) {
    }

    public function index(): Renderable
    {
        $user = auth()->user();
        abort_unless($user->can('school_exam.view') || $user->can('school_exam.marks') || $user->can('school_exam.manage'), 403);

        $campusId = $this->campusId();

        $this->setBreadcrumbTitle(bi('Hifz Exams'))->setBreadcrumbIcon('lucide:book-open-check');

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.hifz-exams.index', [
            'exams' => HifzExam::query()
                ->with('campus:id,name')
                ->withCount(['entries as marked_count' => fn ($q) => $q->whereNotNull('marks')])
                ->when($campusId, fn ($q) => $q->where(fn ($q) => $q->whereNull('campus_id')->orWhere('campus_id', $campusId)))
                ->latest('exam_date')
                ->latest('id')
                ->paginate(20),
            'campuses' => $campusId === null ? Campus::orderBy('name')->pluck('name', 'id') : collect(),
            'ownCampusId' => $campusId,
        ]);
    }

    public function store(StoreHifzExamRequest $request): JsonResponse
    {
        $exam = HifzExam::create($this->withCampus($request->validated()) + ['created_by' => auth()->id()]);

        return response()->json(['success' => true, 'url' => route('school.hifz-exams.marks', $exam->id)]);
    }

    public function update(StoreHifzExamRequest $request, int $exam): JsonResponse
    {
        $this->ownExam($exam)->update($this->withCampus($request->validated()));

        return response()->json(['success' => true]);
    }

    public function destroy(int $exam): JsonResponse
    {
        abort_unless(auth()->user()->can('school_exam.manage'), 403);

        $this->ownExam($exam)->delete();

        return response()->json(['success' => true]);
    }

    /**
     * Marks grid; each change saves itself through saveRow().
     */
    public function marks(int $exam): Renderable
    {
        abort_unless(auth()->user()->can('school_exam.marks'), 403);

        $model = $this->visibleExam($exam);

        $this->setBreadcrumbTitle(bi('Enter Marks') . ' — ' . $model->name)
            ->setBreadcrumbIcon('lucide:pencil-line')
            ->addBreadcrumbItem(bi('Hifz Exams'), route('school.hifz-exams.index'));

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.hifz-exams.marks', [
            'exam' => $model,
            'structure' => $this->setup->forExam($model),
            'rows' => $this->exams->roster($model, $this->campusId())->values(),
            'oldSetup' => $this->exams->usesOldSetup($model),
        ]);
    }

    public function saveRow(SaveHifzExamRowRequest $request, int $exam, int $student): JsonResponse
    {
        $row = $this->exams->saveRow($this->visibleExam($exam), $student, $request->validated(), $this->campusId(), auth()->id());

        return response()->json(['success' => true, 'row' => $row]);
    }

    public function autofill(Request $request, int $exam): JsonResponse
    {
        abort_unless(auth()->user()->can('school_exam.marks'), 403);

        $model = $this->visibleExam($exam);
        $filled = $this->exams->autofill($model, $request->integer('subject_id'), $this->campusId(), auth()->id());

        return response()->json([
            'success' => true,
            'filled' => $filled,
            'rows' => $this->exams->roster($model->refresh(), $this->campusId())->values(),
        ]);
    }

    public function applySetup(int $exam): JsonResponse
    {
        abort_unless(auth()->user()->can('school_exam.manage'), 403);

        $this->exams->applyCurrentSetup($this->ownExam($exam));

        return response()->json(['success' => true]);
    }

    public function results(int $exam): Renderable
    {
        abort_unless(auth()->user()->can('school_exam.view'), 403);

        $model = $this->visibleExam($exam);

        $this->setBreadcrumbTitle(bi('Results') . ' — ' . $model->name)
            ->setBreadcrumbIcon('lucide:trophy')
            ->addBreadcrumbItem(bi('Hifz Exams'), route('school.hifz-exams.index'));

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.hifz-exams.results', $this->resultData($model));
    }

    /**
     * Printable: the result list (?class_id, ?category_id) or a report (?report=class|category).
     */
    public function print(Request $request, int $exam): View
    {
        abort_unless(auth()->user()->can('school_exam.view'), 403);

        $model = $this->visibleExam($exam);
        $report = $request->string('report')->value();

        return view('schoolmanagement::pages.hifz-exams.print', [
            'report' => in_array($report, ['class', 'category'], true) ? $report : null,
        ] + $this->resultData($model, $request->integer('class_id') ?: null, $request->integer('category_id') ?: null));
    }

    /**
     * @return array<string, mixed>
     */
    private function resultData(HifzExam $exam, ?int $classId = null, ?int $categoryId = null): array
    {
        $structure = $this->setup->forExam($exam);
        $roster = $this->exams->roster($exam, $this->campusId())
            ->when($classId, fn ($rows) => $rows->where('class_id', $classId))
            ->when($categoryId, fn ($rows) => $rows->where('category_id', $categoryId));

        return [
            'exam' => $exam,
            'structure' => $structure,
            'rows' => $this->exams->ranked($roster)->values(),
            'reports' => [
                'class' => $this->exams->report($roster, $structure, 'class'),
                'category' => $this->exams->report($roster, $structure, 'category'),
            ],
        ];
    }

    private function campusId(): ?int
    {
        return SchoolScopeService::getUserCampusId(auth()->user());
    }

    /**
     * Campus staff always create for their own campus.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function withCampus(array $data): array
    {
        $data['campus_id'] = $this->campusId() ?? ($data['campus_id'] ?? null);

        return $data;
    }

    private function visibleExam(int $id): HifzExam
    {
        $campusId = $this->campusId();

        return HifzExam::query()
            ->with('campus:id,name')
            ->when($campusId, fn ($q) => $q->where(fn ($q) => $q->whereNull('campus_id')->orWhere('campus_id', $campusId)))
            ->findOrFail($id);
    }

    /**
     * An exam the user may change or delete: both-campus exams only by Admin.
     */
    private function ownExam(int $id): HifzExam
    {
        $campusId = $this->campusId();

        return HifzExam::query()->when($campusId, fn ($q) => $q->where('campus_id', $campusId))->findOrFail($id);
    }
}
