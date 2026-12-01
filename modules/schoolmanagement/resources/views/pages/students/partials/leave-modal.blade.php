<div x-data="{
    open: false,
    isLoading: false,
    studentId: null,
    studentName: '',
    form: { enrollment_status: 'left_self', leaving_date: '{{ now()->toDateString() }}', status_remarks: '' },
    error: '',
    init() {
        window.addEventListener('open-leave-modal', (event) => {
            this.studentId = event.detail.id;
            this.studentName = event.detail.name;
            this.form = { enrollment_status: 'left_self', leaving_date: '{{ now()->toDateString() }}', status_remarks: '' };
            this.error = '';
            this.open = true;
        });
    },
    async save() {
        this.isLoading = true;
        this.error = '';

        try {
            const response = await fetch(`{{ url('admin/school/students') }}/${this.studentId}/leave`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify(this.form),
            });

            const data = await response.json();

            if (!response.ok) {
                this.error = Object.values(data.errors || {}).flat()[0] || data.message || '{{ bi('Something went wrong.') }}';
                return;
            }

            this.open = false;
            window.__currentDt?.load();
        } catch (e) {
            this.error = '{{ bi('Something went wrong.') }}';
        } finally {
            this.isLoading = false;
        }
    }
}">
    <x-modal id="leave-modal">
        <x-slot name="header">{{ bi('Record Leaving') }}</x-slot>

        <p class="text-sm font-medium text-gray-700 dark:text-gray-200 mb-2" x-text="studentName"></p>

        <template x-if="error">
            <div class="alert alert-danger text-sm" role="alert" x-text="error"></div>
        </template>

        <div class="flex flex-col gap-3">
            <div>
                <label class="form-label" for="leave-status">{{ bi('Reason for leaving') }}</label>
                <select id="leave-status" class="form-control" x-model="form.enrollment_status">
                    <option value="left_self">{{ bi('Left (Self)') }}</option>
                    <option value="expelled">{{ bi('Expelled') }}</option>
                    <option value="completed">{{ bi('Completed') }}</option>
                </select>
            </div>
            <div>
                <label class="form-label" for="leave-date">{{ bi('Leaving Date') }}</label>
                <input id="leave-date" type="date" class="form-control" x-model="form.leaving_date" max="{{ now()->toDateString() }}">
            </div>
            <div>
                <label class="form-label" for="leave-remarks">{{ bi('Remarks') }}</label>
                <textarea id="leave-remarks" rows="2" class="form-control-textarea" x-model="form.status_remarks"
                          placeholder="{{ bi('Reason for status change (required)') }}"></textarea>
            </div>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-default" @click="open = false" :disabled="isLoading">
                {{ bi('Cancel') }}
            </button>
            <button type="button" class="btn btn-danger" @click="save()" :disabled="isLoading">
                <span x-show="!isLoading">{{ bi('Save') }}</span>
                <span x-show="isLoading">{{ bi('Saving...') }}</span>
            </button>
        </x-slot>
    </x-modal>
</div>
