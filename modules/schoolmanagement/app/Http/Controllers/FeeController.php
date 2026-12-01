<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Http\Requests\CancelFeeReceiptRequest;
use Modules\SchoolManagement\Http\Requests\StoreFeeRequest;
use Modules\SchoolManagement\Models\Campus;
use Modules\SchoolManagement\Models\FeePayment;
use Modules\SchoolManagement\Models\FeeReceipt;
use Modules\SchoolManagement\Models\Student;
use Modules\SchoolManagement\Services\FeeService;
use Modules\SchoolManagement\Services\SchoolScopeService;

class FeeController extends SchoolManagementController
{
    public function __construct(
        private readonly FeeService $feeService
    ) {
    }

    /**
     * Receipts list with today's / this month's totals.
     */
    public function index(Request $request): Renderable
    {
        abort_unless(auth()->user()->can('school_fee.view'), 403);

        $campusId = SchoolScopeService::getUserCampusId(auth()->user());
        $search = $request->string('search')->trim()->value();

        $receipts = FeeReceipt::query()
            ->with(['student.schoolClass', 'lines:id,receipt_id,fee_month', 'collectedBy'])
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->when(! $campusId && $request->filled('campus'), fn ($q) => $q->where('campus_id', $request->integer('campus')))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('receipt_no', 'like', "%{$search}%")
                        ->orWhereHas('student', fn ($s) => $s->where('student_name', 'like', "%{$search}%")
                            ->orWhere('admission_no', 'like', "%{$search}%")
                            ->orWhere('father_name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('month') && preg_match('/^\d{4}-\d{2}$/', $request->string('month')->value()), function ($q) use ($request) {
                $start = $request->string('month')->value() . '-01';
                $q->whereBetween('payment_date', [$start, date('Y-m-t', strtotime($start))]);
            })
            ->when($request->string('state')->value() === 'cancelled', fn ($q) => $q->whereNotNull('cancelled_at'))
            ->when($request->string('state')->value() === 'active', fn ($q) => $q->whereNull('cancelled_at'))
            ->latest('payment_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $this->setBreadcrumbTitle(bi('Fees'))
            ->setBreadcrumbIcon('lucide:wallet')
            ->setBreadcrumbActionButton(route('school.fees.create'), bi('Collect Fee'), 'lucide:plus', 'school_fee.collect');

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.fees.index', [
            'receipts' => $receipts,
            'stats' => $this->feeService->getDashboardStats($campusId),
            'campuses' => $campusId === null ? Campus::orderBy('name')->get(['id', 'name']) : collect(),
            'filters' => $request->only(['search', 'month', 'state', 'campus']),
        ]);
    }

    /**
     * The fee counter: find a student, tick months, take payment.
     */
    public function create(Request $request): Renderable
    {
        abort_unless(auth()->user()->can('school_fee.collect'), 403);

        $this->setBreadcrumbTitle(bi('Collect Fee'))
            ->setBreadcrumbIcon('lucide:wallet')
            ->addBreadcrumbItem(bi('Fees'), route('school.fees.index'));

        $preselected = null;
        if ($request->filled('student')) {
            $student = $this->scopedStudent($request->integer('student'));
            $preselected = $student ? $this->studentPayload($student) : null;
        }

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.fees.create', [
            'preselected' => $preselected,
            'methods' => $this->methodLabels(),
        ]);
    }

    public function store(StoreFeeRequest $request): RedirectResponse|JsonResponse
    {
        abort_unless($this->scopedStudent($request->integer('student_id')), 403);

        $receipt = $this->feeService->collect($request->validated(), auth()->id());
        $url = route('school.fees.receipt', ['receipt' => $receipt->id, 'print' => 1]);

        if ($request->wantsJson()) {
            return response()->json(['receipt_id' => $receipt->id, 'receipt_no' => $receipt->receipt_no, 'receipt_url' => $url]);
        }

        session()->flash('success', bi('Fee received.') . ' ' . $receipt->receipt_no);

        return redirect()->to($url);
    }

    /**
     * Printable receipt (student copy + office copy).
     */
    public function receipt(Request $request, FeeReceipt $receipt): View
    {
        abort_unless(auth()->user()->can('school_fee.view') || auth()->user()->can('school_fee.collect'), 403);
        $this->authorizeCampus($receipt->campus_id);

        $receipt->load(['student.schoolClass', 'student.section', 'campus', 'lines', 'collectedBy', 'cancelledBy']);

        return view('schoolmanagement::pages.fees.receipt', [
            'receipt' => $receipt,
            'methods' => $this->methodLabels(),
            'autoPrint' => $request->boolean('print') && ! $receipt->isCancelled(),
            'balanceAfter' => collect($this->feeService->dues($receipt->student))
                ->where('advance', false)
                ->sum('remaining'),
        ]);
    }

    public function cancel(CancelFeeReceiptRequest $request, FeeReceipt $receipt): RedirectResponse
    {
        $this->authorizeCampus($receipt->campus_id);

        $this->feeService->cancel($receipt, $request->validated()['cancel_reason'], auth()->id());

        session()->flash('success', bi('Receipt cancelled.') . ' ' . $receipt->receipt_no);

        return redirect()->route('school.fees.index');
    }

    /**
     * Old per-line links keep working: send them to the line's receipt.
     */
    public function show(FeePayment $feePayment): RedirectResponse
    {
        abort_unless(auth()->user()->can('school_fee.view'), 403);
        abort_unless($feePayment->receipt_id, 404);

        return redirect()->route('school.fees.receipt', $feePayment->receipt_id);
    }

    /**
     * Quick student lookup for the fee counter (name, admission no, father, phone).
     */
    public function searchStudent(Request $request): JsonResponse
    {
        abort_unless(auth()->user()->can('school_fee.collect'), 403);

        $search = $request->string('q')->trim()->value();
        $campusId = SchoolScopeService::getUserCampusId(auth()->user());

        $students = Student::query()
            ->with('schoolClass:id,name')
            ->where('enrollment_status', 'enrolled')
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($q) use ($search) {
                    $q->where('student_name', 'like', "%{$search}%")
                        ->orWhere('admission_no', 'like', "%{$search}%")
                        ->orWhere('father_name', 'like', "%{$search}%")
                        ->orWhere('phone_no', 'like', "%{$search}%");
                });
            })
            ->orderBy('student_name')
            ->limit(10)
            ->get(['id', 'student_name', 'father_name', 'admission_no', 'class_id', 'phone_no']);

        return response()->json($students->map(fn (Student $s) => [
            'id' => $s->id,
            'student_name' => $s->student_name ?? '-',
            'father_name' => $s->father_name ?? '',
            'admission_no' => $s->admission_no,
            'class_name' => $s->schoolClass?->name ?? '-',
            'phone_no' => $s->phone_no ?? '',
        ])->values());
    }

    /**
     * A student's fee details and every month still due.
     */
    public function dues(int $student): JsonResponse
    {
        abort_unless(auth()->user()->can('school_fee.collect'), 403);

        $model = $this->scopedStudent($student);
        abort_unless($model, 404);

        return response()->json($this->studentPayload($model));
    }

    /**
     * @return array<string, mixed>
     */
    private function studentPayload(Student $student): array
    {
        $student->loadMissing(['schoolClass:id,name', 'section:id,name']);
        $charge = $this->feeService->currentCharge($student);

        $lastReceipt = FeeReceipt::query()->active()->where('student_id', $student->id)->latest('id')->first(['id', 'receipt_no', 'payment_date', 'amount_paid']);

        return [
            'student' => [
                'id' => $student->id,
                'student_name' => $student->student_name ?? '-',
                'father_name' => $student->father_name ?? '',
                'admission_no' => $student->admission_no,
                'class_name' => $student->schoolClass?->name ?? '-',
                'section_name' => $student->section?->name ?? '',
                'phone_no' => $student->phone_no ?? '',
                'monthly_fee' => $charge['monthly_fee'],
                'food_charges' => $charge['food_charges'],
            ],
            'dues' => $this->feeService->dues($student),
            'last_receipt' => $lastReceipt ? [
                'receipt_no' => $lastReceipt->receipt_no,
                'date' => $lastReceipt->payment_date->format('d-m-Y'),
                'amount' => (float) $lastReceipt->amount_paid,
                'url' => route('school.fees.receipt', $lastReceipt->id),
            ] : null,
        ];
    }

    private function scopedStudent(int $id): ?Student
    {
        $campusId = SchoolScopeService::getUserCampusId(auth()->user());

        return Student::query()
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->find($id);
    }

    private function authorizeCampus(?int $campusId): void
    {
        $userCampus = SchoolScopeService::getUserCampusId(auth()->user());
        abort_if($userCampus !== null && $campusId !== $userCampus, 403);
    }

    /**
     * @return array<string, string>
     */
    private function methodLabels(): array
    {
        return [
            'cash' => bi('Cash'),
            'bank_transfer' => bi('Bank Transfer'),
            'cheque' => bi('Cheque'),
        ];
    }
}
