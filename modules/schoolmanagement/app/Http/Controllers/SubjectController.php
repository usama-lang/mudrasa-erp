<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Http\Requests\StoreSubjectRequest;
use Modules\SchoolManagement\Models\Subject;
use Modules\SchoolManagement\Services\SchoolClassService;
use Modules\SchoolManagement\Services\SchoolScopeService;

class SubjectController extends SchoolManagementController
{
    public function __construct(private readonly SchoolClassService $classService)
    {
    }

    public function index(Request $request): Renderable
    {
        abort_unless(auth()->user()->can('school_exam.manage'), 403);

        $campusId = SchoolScopeService::getUserCampusId(auth()->user());
        $classes = $this->classService->getClassesDropdown($campusId);
        $classId = $request->filled('class_id') ? $request->integer('class_id') : (int) array_key_first($classes);

        $this->setBreadcrumbTitle(bi('Subjects'))->setBreadcrumbIcon('lucide:book-marked');

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.exams.subjects', [
            'classes' => $classes,
            'classId' => $classId ?: null,
            'subjects' => $classId
                ? Subject::query()->where('class_id', $classId)->orderBy('sort_order')->orderBy('name')->get()
                : collect(),
        ]);
    }

    public function store(StoreSubjectRequest $request): RedirectResponse
    {
        $data = $request->validated();
        Subject::create($data + ['sort_order' => $data['sort_order'] ?? 0]);

        session()->flash('success', bi('Subject added.'));

        return redirect()->route('school.subjects.index', ['class_id' => $data['class_id']]);
    }

    public function update(StoreSubjectRequest $request, int $subject): RedirectResponse
    {
        $model = Subject::findOrFail($subject);
        $data = $request->validated();
        $model->update($data + ['sort_order' => $data['sort_order'] ?? 0]);

        session()->flash('success', bi('Subject updated.'));

        return redirect()->route('school.subjects.index', ['class_id' => $model->class_id]);
    }

    public function destroy(int $subject): RedirectResponse
    {
        abort_unless(auth()->user()->can('school_exam.manage'), 403);

        $model = Subject::findOrFail($subject);
        $classId = $model->class_id;
        $model->delete();

        session()->flash('success', bi('Subject deleted.'));

        return redirect()->route('school.subjects.index', ['class_id' => $classId]);
    }
}
