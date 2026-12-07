<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @php
        $oldItems = old('items');
    @endphp
    <form method="POST" action="{{ route('school.accounts.vouchers.store') }}"
          x-data="voucherForm({
              type: @js(old('type', $type)),
              accounts: @js($accounts),
              funds: @js($funds),
              fundId: @js((int) old('fund_id', $funds->first()?->id)),
              items: @js($oldItems),
          })"
          @submit="if (!valid()) { $event.preventDefault(); return; } saving = true"
          class="flex flex-col gap-4">
        @csrf
        <input type="hidden" name="type" :value="type">

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <iconify-icon icon="lucide:circle-alert" width="18" aria-hidden="true"></iconify-icon>
                <ul class="list-none">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Voucher type --}}
        <div role="tablist" aria-label="{{ bi('Voucher Type') }}" class="grid grid-cols-3 gap-2">
            @foreach (['receipt' => ['Receipt Voucher', 'lucide:arrow-down-to-line', 'Money received'], 'payment' => ['Payment Voucher', 'lucide:arrow-up-from-line', 'Money paid out'], 'journal' => ['Journal Voucher', 'lucide:arrow-left-right', 'Adjustment / transfer']] as $value => [$label, $icon, $hint])
                <button type="button" role="tab" :aria-selected="(type === '{{ $value }}').toString()" @click="switchType('{{ $value }}')"
                        :class="type === '{{ $value }}' ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : 'bg-white text-gray-700 dark:bg-white/5 dark:text-gray-200'"
                        class="info-card flex items-center justify-center gap-2 px-3 py-3 text-start">
                    <iconify-icon icon="{{ $icon }}" width="22" aria-hidden="true"></iconify-icon>
                    <span>
                        <span class="block font-bold">{{ bi($label) }}</span>
                        <span class="block text-xs opacity-70">{{ bi($hint) }}</span>
                    </span>
                </button>
            @endforeach
        </div>

        {{-- Header --}}
        <x-card>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label class="form-label" for="v-date">{{ bi('Date') }}</label>
                    <input id="v-date" type="date" name="date" class="form-control" value="{{ old('date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                </div>
                <div>
                    <label class="form-label" for="v-fund">{{ bi('Fund') }}</label>
                    <select id="v-fund" name="fund_id" class="form-control" x-model.number="fundId" required>
                        @foreach ($funds as $f)
                            <option value="{{ $f->id }}">{{ $f->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div x-show="type !== 'journal'">
                    <label class="form-label" for="v-cash" x-text="type === 'receipt' ? @js(bi('Received into')) : @js(bi('Paid from'))"></label>
                    <select id="v-cash" name="cash_account_id" class="form-control" :disabled="type === 'journal'" :required="type !== 'journal'">
                        <template x-for="a in cashAccounts()" :key="a.id">
                            <option :value="a.id" x-text="a.code + ' — ' + a.name" :selected="a.id == @js((int) old('cash_account_id'))"></option>
                        </template>
                    </select>
                </div>
                <div x-show="type !== 'journal'">
                    <label class="form-label" for="v-party" x-text="type === 'receipt' ? @js(bi('Received from')) : @js(bi('Paid to'))"></label>
                    <input id="v-party" name="party" class="form-control" maxlength="150" value="{{ old('party') }}">
                </div>
                <div class="sm:col-span-2">
                    <label class="form-label" for="v-desc">{{ bi('Description') }}</label>
                    <input id="v-desc" name="description" class="form-control" maxlength="1000" value="{{ old('description') }}">
                </div>
                <div>
                    <label class="form-label" for="v-ref">{{ bi('Reference') }}</label>
                    <input id="v-ref" name="reference" class="form-control" maxlength="100" placeholder="{{ bi('Cheque / bill no.') }}" value="{{ old('reference') }}">
                </div>
            </div>
        </x-card>

        {{-- Lines --}}
        <x-card>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                        <tr>
                            <th class="px-2 py-2 w-8">#</th>
                            <th class="px-2 py-2">{{ bi('Account') }}</th>
                            <th class="px-2 py-2">{{ bi('Details') }}</th>
                            <th class="px-2 py-2 w-36 text-end" x-show="type !== 'journal'">{{ bi('Amount') }}</th>
                            <th class="px-2 py-2 w-32 text-end" x-show="type === 'journal'">{{ bi('Debit') }}</th>
                            <th class="px-2 py-2 w-32 text-end" x-show="type === 'journal'">{{ bi('Credit') }}</th>
                            <th class="px-2 py-2 w-10"><span class="sr-only">{{ bi('Remove') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, i) in rows" :key="row.key">
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="px-2 py-1 text-gray-400 tabular-nums" x-text="i + 1"></td>
                                <td class="px-2 py-1">
                                    <select class="form-control !h-9" :name="row.account_id ? `items[${i}][account_id]` : ''" x-model.number="row.account_id" :aria-label="@js(bi('Account')) + ' ' + (i + 1)">
                                        <option value="">{{ bi('Choose account') }}</option>
                                        <template x-for="a in lineAccounts()" :key="a.id">
                                            <option :value="a.id" x-text="a.code + ' — ' + a.name" :selected="a.id == row.account_id"></option>
                                        </template>
                                    </select>
                                </td>
                                <td class="px-2 py-1">
                                    <input class="form-control !h-9" :name="row.account_id ? `items[${i}][description]` : ''" x-model="row.description" maxlength="255" :aria-label="@js(bi('Details')) + ' ' + (i + 1)">
                                </td>
                                <td class="px-2 py-1" x-show="type !== 'journal'">
                                    <input type="number" min="0" step="0.01" class="form-control !h-9 ltr text-end" :name="row.account_id && type !== 'journal' ? `items[${i}][amount]` : ''" x-model.number="row.amount" :aria-label="@js(bi('Amount')) + ' ' + (i + 1)">
                                </td>
                                <td class="px-2 py-1" x-show="type === 'journal'">
                                    <input type="number" min="0" step="0.01" class="form-control !h-9 ltr text-end" :name="row.account_id && type === 'journal' ? `items[${i}][debit]` : ''" x-model.number="row.debit" @input="if (row.debit) row.credit = ''" :aria-label="@js(bi('Debit')) + ' ' + (i + 1)">
                                </td>
                                <td class="px-2 py-1" x-show="type === 'journal'">
                                    <input type="number" min="0" step="0.01" class="form-control !h-9 ltr text-end" :name="row.account_id && type === 'journal' ? `items[${i}][credit]` : ''" x-model.number="row.credit" @input="if (row.credit) row.debit = ''" :aria-label="@js(bi('Credit')) + ' ' + (i + 1)">
                                </td>
                                <td class="px-2 py-1">
                                    <button type="button" class="btn btn-default btn-xs" @click="remove(i)" :disabled="rows.length <= minRows()" aria-label="{{ bi('Remove') }}">
                                        <iconify-icon icon="lucide:x" width="14" aria-hidden="true"></iconify-icon>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                    <tfoot>
                        <tr class="font-semibold">
                            <td colspan="3" class="px-2 py-2">
                                <button type="button" class="btn btn-default btn-sm" @click="add()">
                                    <iconify-icon icon="lucide:plus" width="14" aria-hidden="true"></iconify-icon>{{ bi('Add line') }}
                                </button>
                            </td>
                            <td class="px-2 py-2 text-end tabular-nums" x-show="type !== 'journal'" x-text="money(totalAmount())"></td>
                            <td class="px-2 py-2 text-end tabular-nums" x-show="type === 'journal'" x-text="money(totalDebit())"></td>
                            <td class="px-2 py-2 text-end tabular-nums" x-show="type === 'journal'" x-text="money(totalCredit())"></td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <p x-show="type === 'journal' && totalDebit() !== totalCredit()" class="mt-2 text-sm font-semibold text-red-600">
                {{ bi('Total debit and total credit must be equal.') }}
                (<span class="tabular-nums" x-text="money(Math.abs(totalDebit() - totalCredit()))"></span>)
            </p>

            <div x-show="restrictedWarning()" class="alert alert-warning mt-3" role="alert">
                <iconify-icon icon="lucide:triangle-alert" width="18" aria-hidden="true"></iconify-icon>
                <div>
                    <p class="font-semibold">{{ bi('This fund may only be spent on eligible expenses.') }}</p>
                    <label class="mt-1 flex items-center gap-2 text-sm">
                        <input type="checkbox" name="allow_restricted" value="1" class="form-checkbox" @checked(old('allow_restricted'))>
                        {{ bi('I have checked: this spending is allowed from this fund.') }}
                    </label>
                </div>
            </div>

            <div class="mt-4 flex items-center justify-end gap-3">
                <span class="text-sm text-gray-500">{{ bi('Total') }}: <span class="text-lg font-bold tabular-nums text-gray-900 dark:text-white" x-text="money(type === 'journal' ? totalDebit() : totalAmount())"></span></span>
                <button type="submit" class="btn btn-primary !min-h-11" :disabled="!valid() || saving">
                    <iconify-icon :icon="saving ? 'lucide:loader-circle' : 'lucide:printer'" :class="saving ? 'animate-spin' : ''" width="18" aria-hidden="true"></iconify-icon>
                    {{ bi('Save and print') }}
                </button>
            </div>
        </x-card>
    </form>

    @push('scripts')
    <script>
    function voucherForm({ type, accounts, funds, fundId, items }) {
        let key = 0;
        const blank = () => ({ key: ++key, account_id: '', description: '', amount: '', debit: '', credit: '' });
        return {
            type, accounts, funds, fundId, saving: false,
            rows: (items && items.length ? items.map(i => ({ ...blank(), ...i })) : [blank(), blank()]),
            money(v) { return Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); },
            switchType(t) { this.type = t; while (this.rows.length < this.minRows()) this.add(); },
            minRows() { return this.type === 'journal' ? 2 : 1; },
            add() { this.rows.push(blank()); },
            remove(i) { if (this.rows.length > this.minRows()) this.rows.splice(i, 1); },
            cashAccounts() { return this.accounts.filter(a => a.cash); },
            lineAccounts() {
                if (this.type === 'receipt') return this.accounts.filter(a => !a.cash && a.type !== 'expense');
                if (this.type === 'payment') return this.accounts.filter(a => !a.cash && a.type !== 'income');
                return this.accounts;
            },
            totalAmount() { return this.rows.reduce((s, r) => s + Number(r.amount || 0), 0); },
            totalDebit() { return Math.round(this.rows.reduce((s, r) => s + Number(r.debit || 0), 0) * 100) / 100; },
            totalCredit() { return Math.round(this.rows.reduce((s, r) => s + Number(r.credit || 0), 0) * 100) / 100; },
            restrictedWarning() {
                const fund = this.funds.find(f => f.id === Number(this.fundId));
                if (!fund || !fund.is_restricted) return false;
                return this.rows.some(r => {
                    const a = this.accounts.find(x => x.id === Number(r.account_id));
                    const spending = this.type === 'payment' ? Number(r.amount) > 0 : Number(r.debit) > 0;
                    return a && a.type === 'expense' && !a.zakat && spending;
                });
            },
            valid() {
                const used = this.rows.filter(r => r.account_id);
                if (this.type === 'journal') {
                    return used.length >= 2 && this.totalDebit() > 0 && this.totalDebit() === this.totalCredit();
                }
                return used.length >= 1 && this.totalAmount() > 0;
            },
        };
    }
    </script>
    @endpush
</x-layouts.backend-layout>
