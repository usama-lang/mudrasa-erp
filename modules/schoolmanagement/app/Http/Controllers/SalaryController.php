<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Http\Requests\PaySalaryRequest;
use Modules\SchoolManagement\Models\SalaryPayment;
use Modules\SchoolManagement\Models\Teacher;
use Modules\SchoolManagement\Services\SalaryService;
use Modules\SchoolManagement\Services\SchoolScopeService;

class SalaryController extends SchoolManagementController
{
    public function __construct(private readonly SalaryService $salaryService)
    {
    }

    /**
     * Monthly salary sheet with a pay button per teacher.
     */
    public function index(Request $request): Renderable
    {
        abort_unless(auth()->user()->can('school_salary.pay'), 403);

        $month = preg_match('/^\d{4}-\d{2}$/', $request->string('month')->value()) ? $request->string('month')->value() : now()->format('Y-m');
        $sheet = $this->salaryService->sheet($month, SchoolScopeService::getUserCampusId(auth()->user()));

        $this->setBreadcrumbTitle(bi('Salary Sheet'))->setBreadcrumbIcon('lucide:banknote');

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.salaries.index', [
            'month' => $month,
            'sheet' => $sheet,
            'methods' => $this->methodLabels(),
            'totals' => [
                'due' => $sheet->sum(fn ($r) => (float) $r['teacher']->salary),
                'paid' => $sheet->sum(fn ($r) => (float) ($r['payment']?->net ?? 0)),
                'pending' => $sheet->whereNull('payment')->count(),
            ],
        ]);
    }

    public function pay(PaySalaryRequest $request, int $teacher): RedirectResponse
    {
        $payment = $this->salaryService->pay(
            $teacher,
            $request->validated(),
            SchoolScopeService::getUserCampusId(auth()->user()),
            auth()->id()
        );

        session()->flash('success', bi('Salary paid.'));

        return redirect()->route('school.salaries.index', ['month' => $payment->month]);
    }

    public function history(Request $request): Renderable
    {
        abort_unless(auth()->user()->can('school_salary.view'), 403);

        $campusId = SchoolScopeService::getUserCampusId(auth()->user());
        $month = preg_match('/^\d{4}-\d{2}$/', $request->string('month')->value()) ? $request->string('month')->value() : null;

        $this->setBreadcrumbTitle(bi('Salary History'))->setBreadcrumbIcon('lucide:history');

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.salaries.history', [
            'payments' => $this->salaryService->history([
                'teacher_id' => $request->filled('teacher_id') ? $request->integer('teacher_id') : null,
                'month' => $month,
            ], $campusId),
            'teachers' => Teacher::query()->with('user')
                ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
                ->orderBy('employee_id')->get(),
            'teacherId' => $request->filled('teacher_id') ? $request->integer('teacher_id') : null,
            'month' => $month,
            'methods' => $this->methodLabels(),
        ]);
    }

    public function slip(int $payment): View
    {
        abort_unless(auth()->user()->can('school_salary.view') || auth()->user()->can('school_salary.pay'), 403);

        $model = SalaryPayment::with(['teacher.user', 'campus', 'payer'])->findOrFail($payment);
        $campusId = SchoolScopeService::getUserCampusId(auth()->user());
        abort_if($campusId !== null && $model->campus_id !== $campusId, 403);

        return view('schoolmanagement::pages.salaries.slip', [
            'payment' => $model,
            'methods' => $this->methodLabels(),
        ]);
    }

    public function destroy(int $payment): RedirectResponse
    {
        abort_unless(auth()->user()->can('school_salary.pay'), 403);

        $model = SalaryPayment::findOrFail($payment);
        $campusId = SchoolScopeService::getUserCampusId(auth()->user());
        abort_if($campusId !== null && $model->campus_id !== $campusId, 403);

        $month = $model->month;
        $model->delete();

        session()->flash('success', bi('Salary payment cancelled.'));

        return redirect()->route('school.salaries.index', ['month' => $month]);
    }

    /**
     * @return array<string, string>
     */
    private function methodLabels(): array
    {
        return collect(SalaryPayment::METHODS)->mapWithKeys(fn ($m) => [$m => bi(ucfirst($m))])->all();
    }
}
