<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Http\Requests\StoreHifzRequest;
use Modules\SchoolManagement\Models\HifzRecord;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Services\HifzService;
use Modules\SchoolManagement\Services\SchoolClassService;
use Modules\SchoolManagement\Services\SchoolScopeService;

class HifzController extends SchoolManagementController
{
    public function __construct(
        private readonly HifzService $hifzService,
        private readonly SchoolClassService $classService
    ) {
    }

    /**
     * Daily lesson sheet for a class.
     */
    public function index(Request $request): Renderable
    {
        abort_unless(auth()->user()->can('school_hifz.record'), 403);

        $campusId = SchoolScopeService::getUserCampusId(auth()->user());
        $classId = $request->filled('class_id') ? $request->integer('class_id') : null;
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->string('date')->value()) && $request->string('date')->value() <= now()->toDateString()
            ? $request->string('date')->value()
            : now()->toDateString();

        $this->setBreadcrumbTitle(bi('Daily Lesson'))->setBreadcrumbIcon('lucide:book-open-text');

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.hifz.index', [
            'classId' => $classId,
            'date' => $date,
            'classes' => $this->classService->getClassesDropdown($campusId),
            'sheet' => $classId ? $this->hifzService->dailySheet($classId, $date, $campusId) : collect(),
            'qualities' => $this->qualityLabels(),
        ]);
    }

    public function store(StoreHifzRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $saved = $this->hifzService->saveDay(
            (int) $data['class_id'],
            $data['date'],
            $data['entries'],
            SchoolScopeService::getUserCampusId(auth()->user()),
            auth()->id()
        );

        session()->flash('success', bi('Lessons saved.') . ' (' . $saved . ')');

        return redirect()->route('school.hifz.index', ['class_id' => $data['class_id'], 'date' => $data['date']]);
    }

    /**
     * One student's lesson history and progress (screen or print).
     */
    public function student(Request $request, int $student): Renderable|View
    {
        abort_unless(auth()->user()->can('school_hifz.view'), 403);

        $studentModel = Student::with(['schoolClass', 'campus'])->findOrFail($student);

        $data = [
            'student' => $studentModel,
            'records' => $this->hifzService->history($studentModel->id, $request->boolean('print') ? 500 : 30),
            'summary' => $this->hifzService->qualitySummary($studentModel->id),
            'qualities' => $this->qualityLabels(),
        ];

        if ($request->boolean('print')) {
            return view('schoolmanagement::pages.hifz.print', $data);
        }

        $this->setBreadcrumbTitle($studentModel->student_name ?? bi('Hifz Progress'))
            ->setBreadcrumbIcon('lucide:book-open-text')
            ->addBreadcrumbItem(bi('Daily Lesson'), route('school.hifz.index', ['class_id' => $studentModel->class_id]));

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.hifz.student', $data);
    }

    /**
     * @return array<string, string>
     */
    private function qualityLabels(): array
    {
        return collect(HifzRecord::QUALITIES)->mapWithKeys(fn ($q) => [$q => bi(ucfirst($q))])->all();
    }
}
