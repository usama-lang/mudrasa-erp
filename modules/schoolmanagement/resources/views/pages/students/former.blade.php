<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">

    @include('schoolmanagement::partials.school-datatable-script')

    @php
        $tabs = [
            '' => bi('All'),
            'left_self' => bi('Left (Self)'),
            'expelled' => bi('Expelled'),
            'completed' => bi('Completed'),
        ];
    @endphp

    <x-card>
        <div class="flex flex-col gap-2 mb-3">
            <div role="tablist" aria-label="{{ bi('Former Students') }}" class="flex flex-wrap gap-1"
                 x-data="{ active: '' }">
                @foreach ($tabs as $value => $label)
                    <button type="button" role="tab"
                            :aria-selected="active === '{{ $value }}'"
                            :class="active === '{{ $value }}' ? 'btn-primary' : 'btn-default'"
                            class="btn btn-sm"
                            @click="active = '{{ $value }}'; window.__currentDt.filters.enrollment_status = '{{ $value }}'; window.__currentDt.currentPage = 1; window.__currentDt.load()">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                <input id="dt-search" type="search" class="form-control w-full sm:w-72" placeholder="{{ bi('Search students...') }}">
                <div class="flex items-center gap-2 flex-wrap">
                    @if(\Modules\SchoolManagement\Services\SchoolScopeService::isSuperAdmin(auth()->user()))
                    <select id="dt-campus" class="form-control text-sm" aria-label="{{ bi('All Campuses') }}">
                        <option value="">{{ bi('All Campuses') }}</option>
                        @foreach(\Modules\SchoolManagement\Models\Campus::orderBy('name')->get() as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                    @endif
                    <select id="dt-class" class="form-control text-sm" aria-label="{{ bi('All Classes') }}">
                        <option value="">{{ bi('All Classes') }}</option>
                        @foreach(\Modules\SchoolManagement\Models\SchoolClass::orderBy('name')->get() as $cl)
                        <option value="{{ $cl->id }}">{{ $cl->name }}</option>
                        @endforeach
                    </select>
                    <a href="{{ route('school.students.index') }}" class="btn btn-default">
                        <iconify-icon icon="lucide:graduation-cap" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('Students') }}
                    </a>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table id="school-former-dt" class="w-full text-sm text-start">
                <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                    <tr>
                        <th class="px-3 py-2" data-sort="student_name">{{ bi('Name') }}</th>
                        <th class="px-3 py-2">{{ bi('Father Name') }}</th>
                        <th class="px-3 py-2" data-sort="admission_no">{{ bi('Admission No.') }}</th>
                        <th class="px-3 py-2">{{ bi('Class') }}</th>
                        <th class="px-3 py-2">{{ bi('Reason for leaving') }}</th>
                        <th class="px-3 py-2" data-sort="leaving_date">{{ bi('Leaving Date') }}</th>
                        <th class="px-3 py-2">{{ bi('Remarks') }}</th>
                        <th class="px-3 py-2">{{ bi('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="school-former-dt-body">
                    <tr><td colspan="8" class="text-center py-6 text-gray-500">{{ bi('Loading...') }}</td></tr>
                </tbody>
            </table>
        </div>

        <div id="school-former-dt-pagination" class="mt-3"></div>
    </x-card>

    @push('scripts')
    <script>
    async function schoolReadmit(id) {
        if (!confirm('{{ bi('Re-admit this student?') }}')) return;
        const response = await fetch(`{{ url('admin/school/students') }}/${id}/readmit`, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
            },
        });
        if (!response.ok) {
            alert('{{ bi('Something went wrong.') }}');
            return;
        }
        window.__currentDt?.load();
    }

    const formerDt = new SchoolDatatable({
        url: '{{ route('school.students.data') }}',
        tableId: 'school-former-dt',
        bodyId: 'school-former-dt-body',
        paginationId: 'school-former-dt-pagination',
        columns: ['student_name','father_name','admission_no','class_name','enrollment_status','leaving_date','status_remarks'],
        renderRow: (item) => {
            const e = SchoolDatatable.e;
            const reasonMap = {
                left_self: '<span class="badge badge-warning">{{ bi('Left (Self)') }}</span>',
                expelled:  '<span class="badge badge-danger">{{ bi('Expelled') }}</span>',
                completed: '<span class="badge badge-primary">{{ bi('Completed') }}</span>',
            };
            let actions = SchoolDatatable.actions({
                @can('school_student.view')
                viewUrl: `{{ url('admin/school/students') }}/${item.id}`,
                @endcan
            });
            @can('school_student.edit')
            actions = actions.replace('</div>', `<button type="button" class="btn btn-success btn-xs" onclick="schoolReadmit(${Number(item.id)})">{{ bi('Re-admit') }}</button></div>`);
            @endcan
            return `<tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                <td class="px-3 py-1.5 font-medium">${e(item.student_name)}</td>
                <td class="px-3 py-1.5">${e(item.father_name)}</td>
                <td class="px-3 py-1.5 text-gray-500">${e(item.admission_no)}</td>
                <td class="px-3 py-1.5">${e(item.class_name)}</td>
                <td class="px-3 py-1.5">${reasonMap[item.enrollment_status] || e(item.enrollment_status)}</td>
                <td class="px-3 py-1.5 ltr">${e(item.leaving_date)}</td>
                <td class="px-3 py-1.5 max-w-xs truncate" title="${e(item.status_remarks)}">${e(item.status_remarks)}</td>
                <td class="px-3 py-1.5">${actions}</td>
            </tr>`;
        },
    });
    formerDt.filters.former = 1;
    formerDt.sort = 'leaving_date';
    formerDt.direction = 'desc';
    window.__currentDt = formerDt;
    formerDt.bindSearch('dt-search');
    formerDt.bindFilter('dt-campus', 'campus');
    formerDt.bindFilter('dt-class', 'class');
    formerDt.init();
    </script>
    @endpush

</x-layouts.backend-layout>
