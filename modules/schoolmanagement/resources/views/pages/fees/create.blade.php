<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    <div x-data="feeCounter({
            searchUrl: @js(route('school.fees.search-student')),
            duesUrl: @js(url('admin/school/fees/students')),
            preselected: @js($preselected),
            old: @js([
                'student_id' => old('student_id'),
                'months' => old('months', []),
                'discount' => old('discount'),
                'amount_paid' => old('amount_paid'),
                'payment_method' => old('payment_method', 'cash'),
                'notes' => old('notes'),
            ]),
         })"
         class="flex flex-col gap-4">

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

        {{-- 1. Find the student --}}
        <x-card>
            <label for="fee-search" class="form-label">{{ bi('Find student') }}</label>
            <div class="relative" @click.outside="open = false">
                <iconify-icon icon="lucide:search" width="20" height="20" aria-hidden="true"
                              class="pointer-events-none absolute start-3 top-1/2 -translate-y-1/2 text-gray-400"></iconify-icon>
                <input id="fee-search" type="search" autocomplete="off" x-ref="search"
                       class="form-control !h-12 ps-11 text-base"
                       placeholder="{{ bi('Name, admission no., father name or phone') }}"
                       x-model="query" @input.debounce.250ms="search()" @focus="if (results.length) open = true"
                       @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
                       @keydown.enter.prevent="choose(results[highlight])" @keydown.escape="open = false"
                       role="combobox" :aria-expanded="open.toString()" aria-controls="fee-search-results" aria-autocomplete="list"
                       autofocus>
                <iconify-icon x-show="searching" x-cloak icon="lucide:loader-circle" width="18" aria-hidden="true"
                              class="absolute end-3 top-1/2 -translate-y-1/2 animate-spin text-gray-400"></iconify-icon>

                <ul id="fee-search-results" role="listbox" x-show="open" x-cloak
                    class="absolute z-30 mt-1 max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white p-1 shadow-xl dark:border-gray-700 dark:bg-gray-900">
                    <template x-for="(r, i) in results" :key="r.id">
                        <li role="option" :aria-selected="(i === highlight).toString()"
                            @click="choose(r)" @mouseenter="highlight = i"
                            :class="i === highlight ? 'bg-gray-100 dark:bg-white/10' : ''"
                            class="flex cursor-pointer items-center justify-between gap-3 rounded-md px-3 py-1.5">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-gray-900 dark:text-white" x-text="r.student_name"></span>
                                <span class="block truncate text-xs text-gray-500" x-text="[r.father_name, r.class_name].filter(Boolean).join(' · ')"></span>
                            </span>
                            <span class="ltr shrink-0 text-xs text-gray-500" x-text="r.admission_no"></span>
                        </li>
                    </template>
                    <li x-show="!results.length && !searching" class="px-3 py-3 text-center text-sm text-gray-500">{{ bi('No records found.') }}</li>
                </ul>
            </div>
        </x-card>

        {{-- 2. Dues + 3. Payment --}}
        <template x-if="student">
            <form method="POST" action="{{ route('school.fees.store') }}" class="grid grid-cols-1 gap-4 lg:grid-cols-3"
                  @submit="if (!canSubmit()) { $event.preventDefault(); return; } submitting = true">
                @csrf
                <input type="hidden" name="student_id" :value="student.id">
                <template x-for="m in selected" :key="m">
                    <input type="hidden" name="months[]" :value="m">
                </template>

                <div class="flex flex-col gap-4 lg:col-span-2">
                    {{-- Student card --}}
                    <x-card>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-gray-900 text-white dark:bg-white dark:text-gray-900">
                                    <iconify-icon icon="lucide:graduation-cap" width="24" aria-hidden="true"></iconify-icon>
                                </span>
                                <div>
                                    <h2 class="text-lg font-bold text-gray-900 dark:text-white" x-text="student.student_name"></h2>
                                    <p class="text-sm text-gray-500">
                                        <span x-text="student.father_name"></span>
                                        <span x-show="student.class_name"> · <span x-text="student.class_name"></span></span>
                                        · <span class="ltr" x-text="student.admission_no"></span>
                                    </p>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <span class="badge">{{ bi('Monthly Fee') }}: <span class="tabular-nums" x-text="money(student.monthly_fee)"></span></span>
                                <span class="badge" x-show="student.food_charges > 0">{{ bi('Food Charges') }}: <span class="tabular-nums" x-text="money(student.food_charges)"></span></span>
                                <button type="button" class="btn btn-default btn-sm" @click="reset()">
                                    <iconify-icon icon="lucide:user-round-search" width="14" aria-hidden="true"></iconify-icon>
                                    {{ bi('Another student') }}
                                </button>
                            </div>
                        </div>
                        <p x-show="lastReceipt" class="mt-2 text-xs text-gray-500">
                            {{ bi('Last receipt') }}:
                            <a :href="lastReceipt?.url" target="_blank" rel="noopener" class="link ltr" x-text="lastReceipt?.receipt_no"></a>
                            · <span class="ltr" x-text="lastReceipt?.date"></span>
                            · <span class="tabular-nums" x-text="money(lastReceipt?.amount)"></span>
                        </p>
                    </x-card>

                    {{-- Months --}}
                    <x-card>
                        <div class="mb-2 flex items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ bi('Months due') }}</h3>
                            <div class="flex gap-2" x-show="dues.length">
                                <button type="button" class="btn btn-default btn-sm" @click="selectOverdue()">{{ bi('Up to this month') }}</button>
                                <button type="button" class="btn btn-default btn-sm" @click="selected = []; syncAmount()">{{ bi('Clear') }}</button>
                            </div>
                        </div>

                        <p x-show="!dues.length" class="rounded-lg bg-emerald-50 px-3 py-4 text-center text-sm font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                            {{ bi('All fees are paid. Nothing is due.') }}
                        </p>

                        <ul x-show="dues.length" class="flex flex-col divide-y divide-gray-100 dark:divide-gray-800">
                            <template x-for="d in dues" :key="d.month">
                                <li>
                                    <label class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 hover:bg-gray-50 dark:hover:bg-white/5"
                                           :class="selected.includes(d.month) ? 'bg-gray-50 dark:bg-white/5' : ''">
                                        <input type="checkbox" class="form-checkbox" :value="d.month" x-model="selected" @change="syncAmount()">
                                        <span class="flex-1">
                                            <span class="font-semibold text-gray-900 dark:text-white" x-text="d.label"></span>
                                            <span x-show="d.advance" class="badge badge-info ms-1">{{ bi('Advance') }}</span>
                                            <span x-show="d.paid > 0" class="badge badge-warning ms-1">{{ bi('Part paid') }}: <span class="tabular-nums" x-text="money(d.paid)"></span></span>
                                        </span>
                                        <span class="tabular-nums font-semibold text-gray-900 dark:text-white" x-text="money(d.remaining)"></span>
                                    </label>
                                </li>
                            </template>
                        </ul>
                    </x-card>
                </div>

                {{-- Payment summary --}}
                <div>
                    <x-card class="lg:sticky lg:top-20">
                        <h3 class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ bi('Payment') }}</h3>

                        <dl class="mb-3 flex flex-col gap-1 text-sm">
                            <div class="flex justify-between"><dt class="text-gray-500">{{ bi('Months') }}</dt><dd class="tabular-nums" x-text="selected.length"></dd></div>
                            <div class="flex justify-between"><dt class="text-gray-500">{{ bi('Total Due') }}</dt><dd class="tabular-nums font-semibold" x-text="money(total())"></dd></div>
                        </dl>

                        <div class="flex flex-col gap-3">
                            <div>
                                <label class="form-label" for="fee-discount">{{ bi('Discount') }}</label>
                                <input id="fee-discount" type="number" name="discount" min="0" step="1" inputmode="decimal"
                                       class="form-control ltr" x-model.number="discount" @input="syncAmount()">
                            </div>

                            <div class="flex items-center justify-between rounded-lg bg-gray-900 px-3 py-2 text-white dark:bg-white dark:text-gray-900">
                                <span class="text-sm">{{ bi('Payable') }}</span>
                                <span class="text-xl font-bold tabular-nums" x-text="money(payable())"></span>
                            </div>

                            <div>
                                <label class="form-label" for="fee-amount">{{ bi('Amount Received') }}</label>
                                <input id="fee-amount" type="number" name="amount_paid" min="0" step="1" inputmode="decimal" required
                                       class="form-control !h-12 ltr text-lg font-bold" x-model.number="amount" @input="amountTouched = true">
                                <p x-show="remainingAfter() > 0" class="mt-1 text-xs font-semibold text-amber-600">
                                    {{ bi('Will remain due') }}: <span class="tabular-nums" x-text="money(remainingAfter())"></span>
                                </p>
                                <p x-show="amount > payable()" class="mt-1 text-xs font-semibold text-red-600">{{ bi('Amount received is more than the amount due.') }}</p>
                            </div>

                            <fieldset>
                                <legend class="form-label">{{ bi('Payment Method') }}</legend>
                                <div class="grid grid-cols-3 gap-1">
                                    @foreach ($methods as $value => $label)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="payment_method" value="{{ $value }}" class="peer sr-only" x-model="method">
                                            <span class="block rounded-md border border-gray-300 px-2 py-1 text-center text-xs peer-checked:border-gray-900 peer-checked:bg-gray-900 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-gray-900 dark:border-gray-600 dark:peer-checked:bg-white dark:peer-checked:text-gray-900">{{ $label }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>

                            <details class="text-sm">
                                <summary class="cursor-pointer text-gray-500">{{ bi('Date and notes') }}</summary>
                                <div class="mt-2 flex flex-col gap-2">
                                    <div>
                                        <label class="form-label" for="fee-date">{{ bi('Payment Date') }}</label>
                                        <input id="fee-date" type="date" name="payment_date" class="form-control" value="{{ old('payment_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
                                    </div>
                                    <div>
                                        <label class="form-label" for="fee-notes">{{ bi('Notes') }}</label>
                                        <textarea id="fee-notes" name="notes" rows="2" maxlength="500" class="form-control-textarea" x-model="notes"></textarea>
                                    </div>
                                </div>
                            </details>

                            <button type="submit" class="btn-primary w-full !min-h-12 text-base" :disabled="!canSubmit() || submitting">
                                <iconify-icon :icon="submitting ? 'lucide:loader-circle' : 'lucide:printer'" :class="submitting ? 'animate-spin' : ''" width="18" aria-hidden="true"></iconify-icon>
                                {{ bi('Receive fee and print receipt') }}
                            </button>
                        </div>
                    </x-card>
                </div>
            </form>
        </template>

        <template x-if="!student">
            <p class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('Search a student above to see their dues.') }}</p>
        </template>
    </div>

    @push('scripts')
    <script>
    function feeCounter({ searchUrl, duesUrl, preselected, old }) {
        return {
            query: '', results: [], open: false, highlight: 0, searching: false,
            student: null, dues: [], selected: [], lastReceipt: null,
            discount: 0, amount: 0, amountTouched: false, method: old.payment_method || 'cash', notes: old.notes || '',
            submitting: false,

            init() {
                if (preselected) {
                    this.load(preselected);
                    if (old.student_id && Number(old.student_id) === preselected.student.id) {
                        this.selected = old.months || this.selected;
                        this.discount = Number(old.discount || 0);
                        if (old.amount_paid !== null && old.amount_paid !== undefined) { this.amount = Number(old.amount_paid); this.amountTouched = true; }
                    }
                } else if (old.student_id) {
                    this.fetchDues(old.student_id);
                }
            },
            money(v) { return Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 2 }); },
            async search() {
                const q = this.query.trim();
                if (q.length < 1) { this.results = []; this.open = false; return; }
                this.searching = true;
                try {
                    const r = await fetch(`${searchUrl}?q=${encodeURIComponent(q)}`, { headers: { 'Accept': 'application/json' } });
                    this.results = r.ok ? await r.json() : [];
                    this.highlight = 0;
                    this.open = true;
                } finally { this.searching = false; }
            },
            move(step) {
                if (!this.results.length) return;
                this.highlight = (this.highlight + step + this.results.length) % this.results.length;
            },
            choose(r) {
                if (!r) return;
                this.open = false;
                this.query = r.student_name;
                this.fetchDues(r.id);
            },
            async fetchDues(id) {
                const r = await fetch(`${duesUrl}/${id}/dues`, { headers: { 'Accept': 'application/json' } });
                if (r.ok) this.load(await r.json());
            },
            load(data) {
                this.student = data.student;
                this.dues = data.dues;
                this.lastReceipt = data.last_receipt;
                this.discount = 0;
                this.amountTouched = false;
                this.selectOverdue();
            },
            selectOverdue() {
                this.selected = this.dues.filter(d => !d.advance).map(d => d.month);
                this.syncAmount();
            },
            total() {
                return this.dues.filter(d => this.selected.includes(d.month)).reduce((s, d) => s + Number(d.remaining), 0);
            },
            payable() { return Math.max(0, this.total() - Number(this.discount || 0)); },
            remainingAfter() { return Math.max(0, this.payable() - Number(this.amount || 0)); },
            syncAmount() { if (!this.amountTouched) this.amount = this.payable(); },
            canSubmit() {
                const amount = Number(this.amount || 0), discount = Number(this.discount || 0);
                return this.selected.length > 0 && amount >= 0 && discount <= this.total() && amount <= this.payable() + 0.001 && (amount + discount) > 0;
            },
            reset() {
                this.student = null; this.dues = []; this.selected = []; this.query = ''; this.results = [];
                this.$nextTick(() => this.$refs.search?.focus());
            },
        };
    }
    </script>
    @endpush
</x-layouts.backend-layout>
