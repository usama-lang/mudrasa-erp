<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Http\Requests\SaveFeeSheetRequest;
use Modules\SchoolManagement\Models\Campus;
use Modules\SchoolManagement\Services\AccountReportService;
use Modules\SchoolManagement\Services\FeeRateService;
use Modules\SchoolManagement\Services\SchoolClassService;
use Modules\SchoolManagement\Services\SchoolScopeService;

/**
 * Every student's monthly fee on one screen, edited in a popup.
 */
class FeeSheetController extends SchoolManagementController
{
    public function __construct(
        private readonly FeeRateService $rates,
        private readonly SchoolClassService $classService,
        private readonly AccountReportService $accounts
    ) {
    }

    public function index(Request $request): Renderable
    {
        $user = auth()->user();
        abort_unless($user->can('school_fee.view'), 403);

        $ownCampusId = SchoolScopeService::getUserCampusId($user);
        $campusId = $ownCampusId ?? ($request->integer('campus_id') ?: null);
        $classId = $request->integer('class_id') ?: null;

        $this->setBreadcrumbTitle(bi('Student Fee List'))
            ->setBreadcrumbIcon('lucide:list-checks')
            ->addBreadcrumbItem(bi('Fees'), route('school.fees.index'));

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.fees.sheet', [
            'rows' => $this->rates->sheet($campusId, $classId),
            'classes' => $this->classService->getClassesDropdown($campusId),
            'campuses' => $ownCampusId === null ? Campus::orderBy('name')->pluck('name', 'id') : collect(),
            'classId' => $classId,
            'campusId' => $campusId,
            // Expenses belong to the whole campus, so they are not compared with one class.
            'expense' => $classId === null && $user->can('school_accounts.view')
                ? $this->accounts->overview($campusId)['month_expense']
                : null,
        ]);
    }

    public function update(SaveFeeSheetRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();

        $campusId = SchoolScopeService::getUserCampusId(auth()->user());
        $saved = $this->rates->saveSheet($data['fees'], $data['from_month'], $campusId, auth()->id());
        $message = bi('Fees saved. Students changed:') . ' ' . $saved;

        if ($request->wantsJson()) {
            // The popup updates just these rows, without reloading the page.
            return response()->json([
                'success' => true,
                'changed' => $saved,
                'message' => $message,
                'rows' => $this->rates->sheet($campusId, null, array_keys($data['fees']))->values(),
            ]);
        }

        session()->flash('success', $message);

        return redirect()->route('school.fees.sheet', array_filter([
            'class_id' => $data['class_id'] ?? null,
            'campus_id' => $data['campus_id'] ?? null,
        ]));
    }
}
