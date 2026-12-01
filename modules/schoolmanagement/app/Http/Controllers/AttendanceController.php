<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Http\Requests\StoreAttendanceRequest;
use Modules\SchoolManagement\Models\Attendance;
use Modules\SchoolManagement\Services\AttendanceService;
use Modules\SchoolManagement\Services\SchoolClassService;
use Modules\SchoolManagement\Services\SchoolScopeService;

class AttendanceController extends SchoolManagementController
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
        private readonly SchoolClassService $classService
    ) {
    }

    /**
     * Mark-attendance screen: pick who (a class or teachers) and the day.
     */
    public function index(Request $request): Renderable
    {
        abort_unless(auth()->user()->can('school_attendance.mark'), 403);

        [$type, $classId] = $this->selection($request);
        $date = $this->validDate($request->string('date')->value()) ?? now()->toDateString();
        $campusId = SchoolScopeService::getUserCampusId(auth()->user());

        $this->setBreadcrumbTitle(bi('Mark Attendance'))->setBreadcrumbIcon('lucide:clipboard-check');

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.attendance.mark', [
            'type' => $type,
            'classId' => $classId,
            'date' => $date,
            'classes' => $this->classService->getClassesDropdown($campusId),
            'roster' => $this->attendanceService->roster($type, $classId, $date, $campusId),
        ]);
    }

    public function store(StoreAttendanceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $classId = isset($data['class_id']) ? (int) $data['class_id'] : null;

        $saved = $this->attendanceService->save(
            $data['type'],
            $data['type'] === Attendance::TYPE_STUDENT ? $classId : null,
            $data['date'],
            $data['entries'],
            SchoolScopeService::getUserCampusId(auth()->user()),
            auth()->id()
        );

        session()->flash('success', bi('Attendance saved.') . ' (' . $saved . ')');

        return redirect()->route('school.attendance.index', array_filter([
            'type' => $data['type'],
            'class_id' => $classId,
            'date' => $data['date'],
        ]));
    }

    /**
     * Monthly attendance grid (screen or print).
     */
    public function report(Request $request): Renderable|View
    {
        abort_unless(auth()->user()->can('school_attendance.view'), 403);

        [$type, $classId] = $this->selection($request);
        $month = preg_match('/^\d{4}-\d{2}$/', $request->string('month')->value()) ? $request->string('month')->value() : now()->format('Y-m');
        $campusId = SchoolScopeService::getUserCampusId(auth()->user());
        $classes = $this->classService->getClassesDropdown($campusId);

        $data = [
            'type' => $type,
            'classId' => $classId,
            'month' => $month,
            'classes' => $classes,
            'className' => $classId ? ($classes[$classId] ?? '') : '',
            'grid' => $this->attendanceService->monthly($type, $classId, $month, $campusId),
        ];

        if ($request->boolean('print')) {
            return view('schoolmanagement::pages.attendance.print', $data);
        }

        $this->setBreadcrumbTitle(bi('Attendance Report'))->setBreadcrumbIcon('lucide:calendar-days');

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.attendance.report', $data);
    }

    /**
     * @return array{0: string, 1: ?int}
     */
    private function selection(Request $request): array
    {
        $type = in_array($request->string('type')->value(), Attendance::TYPES, true)
            ? $request->string('type')->value()
            : Attendance::TYPE_STUDENT;

        $classId = $type === Attendance::TYPE_STUDENT && $request->filled('class_id')
            ? $request->integer('class_id')
            : null;

        return [$type, $classId];
    }

    private function validDate(?string $date): ?string
    {
        if (! $date || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > now()->toDateString()) {
            return null;
        }

        return $date;
    }
}
