<?php

declare(strict_types=1);

namespace Modules\SchoolManagement\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\RedirectResponse;
use Modules\SchoolManagement\Http\Requests\StoreAccountFundRequest;
use Modules\SchoolManagement\Http\Requests\StoreAccountRequest;
use Modules\SchoolManagement\Models\Account;
use Modules\SchoolManagement\Models\AccountFund;

/**
 * Chart of accounts and funds (setup screens).
 */
class AccountController extends SchoolManagementController
{
    public function index(): Renderable
    {
        abort_unless(auth()->user()->can('school_accounts.manage'), 403);

        $this->setBreadcrumbTitle(bi('Chart of Accounts'))
            ->setBreadcrumbIcon('lucide:list-tree')
            ->addBreadcrumbItem(bi('Accounts'), route('school.accounts.vouchers.index'));

        return $this->renderViewWithBreadcrumbs('schoolmanagement::pages.accounts.chart', [
            'groups' => Account::query()->whereNull('parent_id')->with('children.children')->orderBy('code')->get(),
            'groupOptions' => Account::query()->where('is_group', true)->orderBy('code')->get(['id', 'code', 'name', 'type']),
            'funds' => AccountFund::query()->orderBy('id')->get(),
            'usedAccounts' => Account::query()->whereHas('lines')->pluck('id')->flip(),
        ]);
    }

    public function store(StoreAccountRequest $request): RedirectResponse
    {
        Account::create($this->accountData($request));

        session()->flash('success', bi('Account saved.'));

        return redirect()->route('school.accounts.chart');
    }

    public function update(StoreAccountRequest $request, Account $account): RedirectResponse
    {
        $data = $this->accountData($request);

        // Once used in vouchers, an account keeps its type so old reports stay correct.
        if ($account->lines()->exists()) {
            unset($data['type'], $data['is_group']);
        }

        $account->update($data);

        session()->flash('success', bi('Account saved.'));

        return redirect()->route('school.accounts.chart');
    }

    public function storeFund(StoreAccountFundRequest $request): RedirectResponse
    {
        AccountFund::create($this->fundData($request));

        session()->flash('success', bi('Fund saved.'));

        return redirect()->route('school.accounts.chart');
    }

    public function updateFund(StoreAccountFundRequest $request, AccountFund $fund): RedirectResponse
    {
        $fund->update($this->fundData($request));

        session()->flash('success', bi('Fund saved.'));

        return redirect()->route('school.accounts.chart');
    }

    /**
     * @return array<string, mixed>
     */
    private function accountData(StoreAccountRequest $request): array
    {
        $data = $request->validated();

        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'type' => $data['type'],
            'parent_id' => $data['parent_id'] ?? null,
            'is_group' => (bool) ($data['is_group'] ?? false),
            'sub_type' => $data['type'] === 'asset' ? ($data['sub_type'] ?? null) : null,
            'zakat_eligible' => $data['type'] === 'expense' && (bool) ($data['zakat_eligible'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function fundData(StoreAccountFundRequest $request): array
    {
        $data = $request->validated();

        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'is_restricted' => (bool) ($data['is_restricted'] ?? false),
            'description' => $data['description'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
    }
}
