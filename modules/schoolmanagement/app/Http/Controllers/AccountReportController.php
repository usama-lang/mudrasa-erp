<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Models\Account;
use Modules\SchoolManagement\Models\AccountFund;
use Modules\SchoolManagement\Services\AccountReportService;
use Modules\SchoolManagement\Services\SchoolScopeService;

/**
 * Ledger, trial balance, income & expenditure, balance sheet and fund statement.
 * Each report renders on screen, or as a print page with ?print=1.
 */
class AccountReportController extends SchoolManagementController
{
    public function __construct(private readonly AccountReportService $reports)
    {
    }

    public function ledger(Request $request): Renderable|View
    {
        [$from, $to, $fundId, $campusId] = $this->filters($request);

        $account = $request->filled('account')
            ? Account::query()->where('is_group', false)->find($request->integer('account'))
            : Account::query()->where('sub_type', 'cash')->orderBy('code')->first();

        return $this->render($request, 'ledger', bi('Ledger'), 'lucide:book-text', [
            'account' => $account,
            'accounts' => Account::query()->where('is_group', false)->orderBy('code')->get(['id', 'code', 'name']),
            'ledger' => $account ? $this->reports->ledger($account, $from, $to, $fundId, $campusId) : null,
        ] + compact('from', 'to', 'fundId'));
    }

    public function trialBalance(Request $request): Renderable|View
    {
        [, $to, $fundId, $campusId] = $this->filters($request);

        return $this->render($request, 'trial-balance', bi('Trial Balance'), 'lucide:scale', [
            'report' => $this->reports->trialBalance($to, $fundId, $campusId),
        ] + compact('to', 'fundId'));
    }

    public function incomeExpenditure(Request $request): Renderable|View
    {
        [$from, $to, $fundId, $campusId] = $this->filters($request);

        return $this->render($request, 'income-expenditure', bi('Income & Expenditure'), 'lucide:trending-up', [
            'report' => $this->reports->incomeExpenditure($from, $to, $fundId, $campusId),
        ] + compact('from', 'to', 'fundId'));
    }

    public function balanceSheet(Request $request): Renderable|View
    {
        [, $to, , $campusId] = $this->filters($request);

        return $this->render($request, 'balance-sheet', bi('Balance Sheet'), 'lucide:landmark', [
            'report' => $this->reports->balanceSheet($to, $campusId),
        ] + compact('to'));
    }

    public function funds(Request $request): Renderable|View
    {
        [$from, $to, , $campusId] = $this->filters($request);

        return $this->render($request, 'funds', bi('Fund Statement'), 'lucide:wallet-cards', [
            'rows' => $this->reports->fundStatement($from, $to, $campusId),
        ] + compact('from', 'to'));
    }

    /**
     * @return array{0: string, 1: string, 2: ?int, 3: ?int}
     */
    private function filters(Request $request): array
    {
        abort_unless(auth()->user()->can('school_accounts.view'), 403);

        $valid = fn (?string $d) => $d && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null;

        // Financial year is January–December.
        $from = $valid($request->string('from')->value()) ?? now()->startOfYear()->toDateString();
        $to = $valid($request->string('to')->value()) ?? now()->toDateString();
        $fundId = $request->filled('fund') ? $request->integer('fund') : null;

        return [$from, $to, $fundId, SchoolScopeService::getUserCampusId(auth()->user())];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(Request $request, string $view, string $title, string $icon, array $data): Renderable|View
    {
        $data += [
            'title' => $title,
            'reportRoute' => $request->route()->getName(),
            'fundOptions' => AccountFund::query()->orderBy('id')->get(['id', 'name']),
            'fundName' => isset($data['fundId']) && $data['fundId'] ? AccountFund::find($data['fundId'])?->name : null,
        ];

        if ($request->boolean('print')) {
            return view('schoolmanagement::pages.accounts.reports.print', $data + ['report_view' => $view]);
        }

        $this->setBreadcrumbTitle($title)
            ->setBreadcrumbIcon($icon)
            ->addBreadcrumbItem(bi('Accounts'), route('school.accounts.vouchers.index'));

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.accounts.reports.screen', $data + ['report_view' => $view]);
    }
}
