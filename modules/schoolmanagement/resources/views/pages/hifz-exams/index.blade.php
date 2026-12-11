<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @include('schoolmanagement::partials.school-fetch-script')

    <div class="flex flex-col gap-4"
         x-data="{
            open: false,
            isLoading: false,
            error: '',
            url: '',
            method: 'POST',
            form: {},
            show(exam = null) {
                this.url = exam ? exam.url : @js(route('school.hifz-exams.store'));
                this.method = exam ? 'PUT' : 'POST';
                this.form = exam ? { ...exam.form } : { name: '', session: '', exam_date: @js(now()->toDateString()), campus_id: '' };
                this.error = '';
                this.open = true;
            },
            async save() {
                if (this.isLoading) return;
                this.isLoading = true;
                this.error = '';
                try {
                    const data = await schoolFetch(this.method, this.url, this.form);
                    data.url ? window.location.assign(data.url) : window.location.reload();
                } catch (e) {
                    this.error = e.message;
                    this.isLoading = false;
                }
            },
            async remove(url, row) {
                if (! confirm(@js(bi('Delete this exam and all its marks?')))) return;
                try {
                    await schoolFetch('DELETE', url);
                    row.remove();
                } catch (e) {
                    window.showToast?.('error', e.message, '');
                }
            }
         }">
        <x-card>
            <div class="mb-3 flex flex-wrap items-center justify-end gap-2">
                @can('school_exam.manage')
                    <a href="{{ route('school.hifz-exams.setup') }}" class="btn btn-default">
                        <iconify-icon icon="lucide:sliders-horizontal" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('Categories & Subjects') }}
                    </a>
                    <button type="button" class="btn btn-primary" @click="show()">
                        <iconify-icon icon="lucide:plus" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('New Exam') }}
                    </button>
                @endcan
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                        <tr>
                            <th class="px-3 py-2 text-start">{{ bi('Exam Name') }}</th>
                            <th class="px-3 py-2 text-start">{{ bi('Session') }}</th>
                            <th class="px-3 py-2 text-start">{{ bi('Date') }}</th>
                            <th class="px-3 py-2 text-start">{{ bi('Campus') }}</th>
                            <th class="px-3 py-2 text-start">{{ bi('Students marked') }}</th>
                            <th class="px-3 py-2 text-start">{{ bi('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($exams as $exam)
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="px-3 py-1.5 font-medium text-gray-900 dark:text-white">{{ $exam->name }}</td>
                                <td class="px-3 py-1.5">{{ $exam->session }}</td>
                                <td class="px-3 py-1.5"><bdi dir="ltr">{{ $exam->exam_date->format('d-m-Y') }}</bdi></td>
                                <td class="px-3 py-1.5">{{ $exam->campus?->name ?? bi('All Campuses') }}</td>
                                <td class="px-3 py-1.5 tabular-nums">{{ $exam->marked_count }}</td>
                                <td class="px-3 py-1.5">
                                    <div class="flex flex-wrap gap-1">
                                        @can('school_exam.manage')
                                            <a href="{{ route('school.hifz-exams.paper', $exam->id) }}" class="btn btn-default btn-xs">
                                                <iconify-icon icon="lucide:file-question" width="14" aria-hidden="true"></iconify-icon>
                                                {{ bi('Paper & Sheets') }}
                                            </a>
                                        @endcan
                                        @can('school_exam.marks')
                                            <a href="{{ route('school.hifz-exams.marks', $exam->id) }}" class="btn btn-primary btn-xs">
                                                <iconify-icon icon="lucide:pencil-line" width="14" aria-hidden="true"></iconify-icon>
                                                {{ bi('Enter Marks') }}
                                            </a>
                                        @endcan
                                        @can('school_exam.view')
                                            <a href="{{ route('school.hifz-exams.results', $exam->id) }}" class="btn btn-default btn-xs">
                                                <iconify-icon icon="lucide:trophy" width="14" aria-hidden="true"></iconify-icon>
                                                {{ bi('Results') }}
                                            </a>
                                            <a href="{{ route('school.hifz-exams.cards', $exam->id) }}" target="_blank" rel="noopener" class="btn btn-default btn-xs">
                                                <iconify-icon icon="lucide:id-card" width="14" aria-hidden="true"></iconify-icon>
                                                {{ bi('Result Cards') }}
                                            </a>
                                        @endcan
                                        @if (auth()->user()->can('school_exam.manage') && ($ownCampusId === null || $exam->campus_id === $ownCampusId))
                                            <button type="button" class="btn btn-default btn-xs" aria-label="{{ bi('Edit') }}: {{ $exam->name }}"
                                                    @click="show({{ \Illuminate\Support\Js::from(['url' => route('school.hifz-exams.update', $exam->id), 'form' => ['name' => $exam->name, 'session' => $exam->session ?? '', 'exam_date' => $exam->exam_date->toDateString(), 'campus_id' => $exam->campus_id ?? '']]) }})">
                                                <iconify-icon icon="lucide:pencil" width="14" aria-hidden="true"></iconify-icon>
                                            </button>
                                            <button type="button" class="btn btn-danger btn-xs" aria-label="{{ bi('Delete') }}: {{ $exam->name }}"
                                                    @click="remove(@js(route('school.hifz-exams.destroy', $exam->id)), $el.closest('tr'))">
                                                <iconify-icon icon="lucide:trash-2" width="14" aria-hidden="true"></iconify-icon>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-8 text-center text-gray-500 dark:text-gray-400">{{ bi('No hifz exam yet. Check the categories and subjects, then add a new exam.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $exams->links() }}</div>
        </x-card>

        @can('school_exam.manage')
            <x-modal id="hifz-exam-modal">
                <x-slot name="header">{{ bi('Hifz Exam') }}</x-slot>

                <form class="flex flex-col gap-4" id="hifz-exam-form" @submit.prevent="save()">
                    <div x-show="error" role="alert" class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300" x-text="error"></div>
                    <div>
                        <label class="form-label" for="hifz-exam-name">{{ bi('Exam Name') }}</label>
                        <input id="hifz-exam-name" class="form-control" required maxlength="150" list="hifz-exam-names" x-model="form.name">
                        <datalist id="hifz-exam-names">
                            <option value="{{ bi('Quarterly Exam') }}">
                            <option value="{{ bi('Half-yearly Exam') }}">
                            <option value="{{ bi('Annual Exam') }}">
                        </datalist>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="form-label" for="hifz-exam-date">{{ bi('Date') }}</label>
                            <input id="hifz-exam-date" type="date" class="form-control" required x-model="form.exam_date">
                        </div>
                        <div>
                            <label class="form-label" for="hifz-exam-session">{{ bi('Session') }}</label>
                            <input id="hifz-exam-session" class="form-control" maxlength="30" placeholder="1448" x-model="form.session">
                        </div>
                    </div>
                    @if ($campuses->isNotEmpty())
                        <div>
                            <label class="form-label" for="hifz-exam-campus">{{ bi('Campus') }}</label>
                            <select id="hifz-exam-campus" class="form-control" x-model="form.campus_id">
                                <option value="">{{ bi('All Campuses') }}</option>
                                @foreach ($campuses as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </form>

                <x-slot name="footer">
                    <button type="button" class="btn btn-default" @click="open = false" :disabled="isLoading">{{ bi('Cancel') }}</button>
                    <button type="submit" form="hifz-exam-form" class="btn btn-primary" :disabled="isLoading">
                        <span x-text="isLoading ? @js(bi('Saving...')) : @js(bi('Save'))"></span>
                    </button>
                </x-slot>
            </x-modal>
        @endcan
    </div>
</x-layouts.backend-layout>
