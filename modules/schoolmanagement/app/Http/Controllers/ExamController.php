<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Http\Requests\SaveExamMarksRequest;
use Modules\SchoolManagement\Http\Requests\StoreExamRequest;
use Modules\SchoolManagement\Models\Exam;
use Modules\SchoolManagement\Models\SchoolClass;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Services\ResultService;
use Modules\SchoolManagement\Services\SchoolClassService;
use Modules\SchoolManagement\Services\SchoolScopeService;

class ExamController extends SchoolManagementController
{
    public function __construct(
        private readonly ResultService $resultService,
        private readonly SchoolClassService $classService
    ) {
    }

    public function index(Request $request): Renderable
    {
        $this->authorizeAny(['school_exam.view', 'school_exam.marks', 'school_exam.manage']);

        $campusId = SchoolScopeService::getUserCampusId(auth()->user());

        $exams = Exam::query()
            ->with('schoolClass')
            ->when($campusId, fn ($q) => $q->whereHas('schoolClass', fn ($c) => $c->where('campus_id', $campusId)))
            ->when($request->filled('class_id'), fn ($q) => $q->where('class_id', $request->integer('class_id')))
            ->latest('start_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $this->setBreadcrumbTitle(bi('Exams'))->setBreadcrumbIcon('lucide:file-check-2');

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.exams.index', [
            'exams' => $exams,
            'classes' => $this->classService->getClassesDropdown($campusId),
            'classId' => $request->filled('class_id') ? $request->integer('class_id') : null,
        ]);
    }

    public function store(StoreExamRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['campus_id'] = SchoolClass::whereKey($data['class_id'])->value('campus_id');

        $exam = Exam::create($data);

        session()->flash('success', bi('Exam created. Now enter marks.'));

        return redirect()->route('school.exams.marks', $exam->id);
    }

    public function update(StoreExamRequest $request, int $exam): RedirectResponse
    {
        $model = Exam::findOrFail($exam);
        $data = $request->validated();
        $data['campus_id'] = SchoolClass::whereKey($data['class_id'])->value('campus_id');
        $model->update($data);

        session()->flash('success', bi('Exam updated.'));

        return redirect()->route('school.exams.index');
    }

    public function destroy(int $exam): RedirectResponse
    {
        abort_unless(auth()->user()->can('school_exam.manage'), 403);

        Exam::findOrFail($exam)->delete();

        session()->flash('success', bi('Exam deleted.'));

        return redirect()->route('school.exams.index');
    }

    /**
     * Marks entry grid: students × subjects.
     */
    public function marks(int $exam): Renderable
    {
        abort_unless(auth()->user()->can('school_exam.marks'), 403);

        $model = Exam::with('schoolClass')->findOrFail($exam);

        $this->setBreadcrumbTitle(bi('Enter Marks') . ' — ' . $model->name)
            ->setBreadcrumbIcon('lucide:pencil-line')
            ->addBreadcrumbItem(bi('Exams'), route('school.exams.index'));

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.exams.marks', [
            'exam' => $model,
            'subjects' => $this->resultService->subjects($model),
            'students' => $this->resultService->students($model),
            'marks' => $this->resultService->marksMap($model),
        ]);
    }

    public function saveMarks(SaveExamMarksRequest $request, int $exam): RedirectResponse
    {
        $model = Exam::findOrFail($exam);
        $saved = $this->resultService->saveMarks($model, $request->validated()['marks']);

        session()->flash('success', bi('Marks saved.') . ' (' . $saved . ')');

        return redirect()->route('school.exams.marks', $model->id);
    }

    /**
     * Class result sheet (screen or print).
     */
    public function results(Request $request, int $exam): Renderable|View
    {
        abort_unless(auth()->user()->can('school_exam.view'), 403);

        $model = Exam::with(['schoolClass', 'campus'])->findOrFail($exam);
        $data = ['exam' => $model] + $this->resultService->results($model);

        if ($request->boolean('print')) {
            return view('schoolmanagement::pages.exams.print-sheet', $data);
        }

        $this->setBreadcrumbTitle(bi('Results') . ' — ' . $model->name)
            ->setBreadcrumbIcon('lucide:trophy')
            ->addBreadcrumbItem(bi('Exams'), route('school.exams.index'));

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.exams.results', $data);
    }

    /**
     * Printable result card for one student, or for the whole class (?student=all).
     */
    public function card(Request $request, int $exam): View
    {
        abort_unless(auth()->user()->can('school_exam.view'), 403);

        $model = Exam::with(['schoolClass', 'campus'])->findOrFail($exam);
        $result = $this->resultService->results($model);

        $rows = $result['rows'];
        if ($request->input('student') !== 'all') {
            $studentId = $request->integer('student');
            abort_unless(Student::whereKey($studentId)->exists(), 404);
            $rows = $rows->filter(fn ($r) => $r['student']->id === $studentId)->values();
            abort_if($rows->isEmpty(), 404);
        }

        return view('schoolmanagement::pages.exams.print-card', [
            'exam' => $model,
            'subjects' => $result['subjects'],
            'rows' => $rows,
            'max_total' => $result['max_total'],
            'class_size' => $result['rows']->count(),
        ]);
    }

    /**
     * @param  string[]  $permissions
     */
    private function authorizeAny(array $permissions): void
    {
        $user = auth()->user();
        abort_unless(collect($permissions)->contains(fn ($p) => $user->can($p)), 403);
    }
}
