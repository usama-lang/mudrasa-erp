<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\SchoolManagement\Http\Requests\CancelVoucherRequest;
use Modules\SchoolManagement\Http\Requests\StoreVoucherRequest;
use Modules\SchoolManagement\Models\Account;
use Modules\SchoolManagement\Models\AccountFund;
use Modules\SchoolManagement\Models\Voucher;
use Modules\SchoolManagement\Services\AccountingService;
use Modules\SchoolManagement\Services\AccountReportService;
use Modules\SchoolManagement\Services\SchoolScopeService;

class VoucherController extends SchoolManagementController
{
    public function __construct(
        private readonly AccountingService $accounting,
        private readonly AccountReportService $reports
    ) {
    }

    /**
     * Accounts home: headline figures, fund balances and the day book.
     */
    public function index(Request $request): Renderable
    {
        abort_unless(auth()->user()->can('school_accounts.view'), 403);

        $campusId = $this->campusId();
        $from = $this->date($request->string('from')->value()) ?? now()->startOfMonth()->toDateString();
        $to = $this->date($request->string('to')->value()) ?? now()->toDateString();

        $vouchers = Voucher::query()
            ->with(['fund:id,name', 'creator'])
            ->when($campusId, fn ($q) => $q->where('campus_id', $campusId))
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->when(in_array($request->string('type')->value(), Voucher::TYPES, true), fn ($q) => $q->where('type', $request->string('type')->value()))
            ->when($request->filled('fund'), fn ($q) => $q->where('fund_id', $request->integer('fund')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->string('search')->trim()->value();
                $q->where(fn ($q) => $q->where('voucher_no', 'like', "%{$s}%")->orWhere('party', 'like', "%{$s}%")->orWhere('description', 'like', "%{$s}%"));
            })
            ->latest('date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $this->setBreadcrumbTitle(bi('Accounts'))
            ->setBreadcrumbIcon('lucide:landmark')
            ->setBreadcrumbActionButton(route('school.accounts.vouchers.create'), bi('New Voucher'), 'lucide:plus', 'school_accounts.entry');

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.accounts.vouchers.index', [
            'vouchers' => $vouchers,
            'overview' => $this->reports->overview($campusId),
            'funds' => $this->reports->fundStatement(now()->startOfYear()->toDateString(), now()->toDateString(), $campusId),
            'fundOptions' => AccountFund::query()->orderBy('id')->get(['id', 'name']),
            'filters' => ['from' => $from, 'to' => $to] + $request->only(['type', 'fund', 'search']),
        ]);
    }

    public function create(Request $request): Renderable
    {
        abort_unless(auth()->user()->can('school_accounts.entry'), 403);

        $type = in_array($request->string('type')->value(), Voucher::TYPES, true) ? $request->string('type')->value() : Voucher::TYPE_PAYMENT;

        $this->setBreadcrumbTitle(bi('New Voucher'))
            ->setBreadcrumbIcon('lucide:file-plus-2')
            ->addBreadcrumbItem(bi('Accounts'), route('school.accounts.vouchers.index'));

        $accounts = Account::query()->postable()->orderBy('code')->get(['id', 'code', 'name', 'type', 'sub_type', 'zakat_eligible']);

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.accounts.vouchers.create', [
            'type' => $type,
            'accounts' => $accounts->map(fn (Account $a) => [
                'id' => $a->id, 'code' => $a->code, 'name' => $a->name, 'type' => $a->type,
                'cash' => $a->isCashOrBank(), 'zakat' => $a->zakat_eligible,
            ])->values(),
            'funds' => AccountFund::query()->active()->orderBy('id')->get(['id', 'name', 'is_restricted']),
        ]);
    }

    public function store(StoreVoucherRequest $request): RedirectResponse
    {
        $voucher = $this->accounting->createVoucher($request->validated(), $this->campusId(), auth()->id());

        session()->flash('success', bi('Voucher saved.') . ' ' . $voucher->voucher_no);

        return redirect()->route('school.accounts.vouchers.show', ['voucher' => $voucher->id, 'print' => 1]);
    }

    /**
     * Printable voucher / receipt.
     */
    public function show(Request $request, Voucher $voucher): View
    {
        abort_unless(auth()->user()->can('school_accounts.view') || auth()->user()->can('school_accounts.entry'), 403);
        $this->authorizeCampus($voucher->campus_id);

        $voucher->load(['lines.account', 'fund', 'campus', 'creator', 'canceller']);

        // Money received goes out on the madrasa receipt slip; payments and
        // journals keep the voucher layout with its approval signatures.
        $view = $voucher->type === Voucher::TYPE_RECEIPT ? 'receipt' : 'print';

        return view("schoolmanagement::pages.accounts.vouchers.{$view}", [
            'voucher' => $voucher,
            'autoPrint' => $request->boolean('print') && ! $voucher->isCancelled(),
        ]);
    }

    public function cancel(CancelVoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $this->authorizeCampus($voucher->campus_id);

        $this->accounting->cancel($voucher, $request->validated()['cancel_reason'], auth()->id());

        session()->flash('success', bi('Voucher cancelled.') . ' ' . $voucher->voucher_no);

        return redirect()->route('school.accounts.vouchers.index');
    }

    private function campusId(): ?int
    {
        return SchoolScopeService::getUserCampusId(auth()->user());
    }

    private function authorizeCampus(?int $campusId): void
    {
        $userCampus = $this->campusId();
        abort_if($userCampus !== null && $campusId !== $userCampus, 403);
    }

    private function date(?string $value): ?string
    {
        return $value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
