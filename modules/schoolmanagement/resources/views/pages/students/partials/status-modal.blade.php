{{--
    Popup to switch a student between active and inactive; one click saves.
    Open it with an `open-status-modal` window event: { id: 1, name: 'Ali', status: true }
--}}
<div x-data="{
    open: false,
    isLoading: false,
    id: null,
    name: '',
    status: true,
    error: '',
    show(detail) {
        this.id = detail.id;
        this.name = detail.name;
        this.status = detail.status;
        this.error = '';
        this.open = true;
    },
    async save(status) {
        if (this.isLoading) return;
        if (status === this.status) { this.open = false; return; }
        this.isLoading = true;
        this.error = '';

        try {
            const response = await fetch(`{{ url('admin/school/students') }}/${this.id}/status`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({ status }),
            });
            const data = await response.json();

            if (! response.ok) {
                this.error = Object.values(data.errors || {}).flat()[0] || data.message || '{{ bi('Something went wrong.') }}';
                return;
            }

            this.open = false;
            window.__currentDt?.updateRow(this.id, { status: data.status });
            window.showToast?.('success', '{{ bi('Status saved.') }}', this.name);
        } catch (e) {
            this.error = '{{ bi('Something went wrong.') }}';
        } finally {
            this.isLoading = false;
        }
    }
}" @open-status-modal.window="show($event.detail)">
    <x-modal id="status-modal">
        <x-slot name="header">{{ bi('Change Status') }}</x-slot>

        <div class="flex flex-col gap-4">
            <p class="font-medium text-gray-900 dark:text-white" x-text="name"></p>

            <div x-show="error" role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300" x-text="error"></div>

            <div class="grid grid-cols-2 gap-3" role="group" aria-label="{{ bi('Status') }}">
                <button type="button" class="btn justify-center" :class="status ? 'btn-success' : 'btn-default'" :aria-pressed="status" :disabled="isLoading" @click="save(true)">
                    {{ bi('Active') }}
                </button>
                <button type="button" class="btn justify-center" :class="status ? 'btn-default' : 'btn-danger'" :aria-pressed="! status" :disabled="isLoading" @click="save(false)">
                    {{ bi('Inactive') }}
                </button>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400" x-text="isLoading ? '{{ bi('Saving...') }}' : '{{ bi('Click once to save.') }}'"></p>
        </div>

        <x-slot name="footer">
            <button type="button" class="btn btn-default" @click="open = false" :disabled="isLoading">{{ bi('Cancel') }}</button>
        </x-slot>
    </x-modal>
</div>
