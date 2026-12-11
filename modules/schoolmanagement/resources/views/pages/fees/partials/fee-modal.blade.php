{{--
    Popup to set the monthly fee of one student, or of several at once.
    Open it with an `open-fee-modal` window event:
    { ids: [1], name: 'Ali', fee: 3000, food: 500 }  (food: null when the student does not pay for food)
    After saving it fires `fees-saved` with the changed rows, so the page updates without reloading.
--}}
<div x-data="{
    open: false,
    isLoading: false,
    ids: [],
    name: '',
    fee: '',
    food: null,
    fromMonth: '{{ now()->format('Y-m') }}',
    error: '',
    show(detail) {
        this.ids = detail.ids;
        this.name = detail.name;
        this.fee = detail.fee ?? '';
        this.food = detail.food ?? null;
        this.fromMonth = '{{ now()->format('Y-m') }}';
        this.error = '';
        this.open = true;
        setTimeout(() => { const i = document.getElementById('fee-modal-fee'); i.focus(); i.select(); }, 150);
    },
    async save() {
        if (this.isLoading) return;
        this.isLoading = true;
        this.error = '';

        const row = { monthly_fee: this.fee };
        if (this.food !== null) row.food_charges = this.food;

        try {
            const response = await fetch('{{ route('school.fees.sheet.update') }}', {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({ from_month: this.fromMonth, fees: Object.fromEntries(this.ids.map(id => [id, row])) }),
            });
            const data = await response.json();

            if (! response.ok) {
                this.error = Object.values(data.errors || {}).flat()[0] || data.message || '{{ bi('Something went wrong.') }}';
                return;
            }

            this.open = false;
            (data.rows || []).forEach(row => window.__currentDt?.updateRow(row.id, { monthly_fee: row.fee, food_charges: row.pays_food ? row.food : null }));
            window.dispatchEvent(new CustomEvent('fees-saved', { detail: data.rows || [] }));
            window.showToast?.('success', data.message, this.name);
        } catch (e) {
            this.error = '{{ bi('Something went wrong.') }}';
        } finally {
            this.isLoading = false;
        }
    }
}" @open-fee-modal.window="show($event.detail)">
    <x-modal id="fee-modal">
        <x-slot name="header">{{ bi('Edit Fee') }}</x-slot>

        <div class="flex flex-col gap-4">
            <p class="font-medium text-gray-900 dark:text-white" x-text="name"></p>

            <div x-show="error" role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300" x-text="error"></div>

            <div>
                <label class="form-label" for="fee-modal-fee">{{ bi('Monthly Fee (PKR)') }}</label>
                <input id="fee-modal-fee" type="number" min="0" step="any" class="form-control" x-model="fee" @keydown.enter.prevent="save()">
            </div>

            <div x-show="food !== null">
                <label class="form-label" for="fee-modal-food">{{ bi('Food Charges (PKR)') }}</label>
                <input id="fee-modal-food" type="number" min="0" step="any" class="form-control" x-model="food" @keydown.enter.prevent="save()">
            </div>

            <div>
                <label class="form-label" for="fee-modal-month">{{ bi('Applies from month') }}</label>
                <input id="fee-modal-month" type="month" class="form-control" x-model="fromMonth" max="{{ now()->format('Y-m') }}" aria-describedby="fee-modal-month-help">
                <p id="fee-modal-month-help" class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ bi('Months before this keep the old fee.') }}</p>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-default" @click="open = false" :disabled="isLoading">{{ bi('Cancel') }}</button>
            <button type="button" class="btn btn-primary" @click="save()" :disabled="isLoading">
                <span x-show="!isLoading">{{ bi('Save') }}</span>
                <span x-show="isLoading">{{ bi('Saving...') }}</span>
            </button>
        </x-slot>
    </x-modal>
</div>
