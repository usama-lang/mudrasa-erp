<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">

    @include('schoolmanagement::partials.school-datatable-script')

    <x-card>
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 mb-3">
            <input id="dt-search" type="search" class="form-control w-full sm:w-72" placeholder="{{ bi('Search students...') }}">
            <div class="flex items-center gap-2 flex-wrap">
                @if(\Modules\SchoolManagement\Services\SchoolScopeService::isSuperAdmin(auth()->user()))
                <select id="dt-campus" class="form-control text-sm">
                    <option value="">{{ bi('All Campuses') }}</option>
                    @foreach(\Modules\SchoolManagement\Models\Campus::orderBy('name')->get() as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                @endif
                <select id="dt-department" class="form-control text-sm">
                    <option value="">{{ bi('All Departments') }}</option>
                    @foreach(\Modules\SchoolManagement\Models\Department::orderBy('name')->get() as $d)
                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                    @endforeach
                </select>
                <select id="dt-class" class="form-control text-sm">
                    <option value="">{{ bi('All Classes') }}</option>
                    @foreach(\Modules\SchoolManagement\Models\SchoolClass::orderBy('name')->get() as $cl)
                    <option value="{{ $cl->id }}">{{ $cl->name }}</option>
                    @endforeach
                </select>
                <select id="dt-status" class="form-control text-sm">
                    <option value="">{{ bi('All Status') }}</option>
                    <option value="1">{{ bi('Active') }}</option>
                    <option value="0">{{ bi('Inactive') }}</option>
                </select>
                <a href="{{ route('school.students.former') }}" class="btn btn-default">
                    <iconify-icon icon="lucide:user-round-x" width="16" aria-hidden="true"></iconify-icon>
                    {{ bi('Former Students') }}
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table id="school-student-dt" class="w-full text-sm text-start">
                <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                    <tr>
                        <th class="px-3 py-2" data-sort="student_name">{{ bi('Name') }}</th>
                        <th class="px-3 py-2">{{ bi('Father Name') }}</th>
                        <th class="px-3 py-2" data-sort="admission_no">{{ bi('Admission No.') }}</th>
                        <th class="px-3 py-2">{{ bi('Campus') }}</th>
                        <th class="px-3 py-2">{{ bi('Class') }}</th>
                        <th class="px-3 py-2">{{ bi('Phone') }}</th>
                        <th class="px-3 py-2">{{ bi('Monthly Fee') }}</th>
                        <th class="px-3 py-2">{{ bi('Para Quantity') }}</th>
                        <th class="px-3 py-2" data-sort="status">{{ bi('Status') }}</th>
                        <th class="px-3 py-2">{{ bi('Actions') }}</th>
                    </tr>
                </thead>
                <tbody id="school-student-dt-body">
                    <tr><td colspan="10" class="text-center py-6 text-gray-500">{{ bi('Loading...') }}</td></tr>
                </tbody>
            </table>
        </div>

        <div id="school-student-dt-pagination" class="mt-3"></div>
    </x-card>

    @can('school_student.edit')
        @include('schoolmanagement::pages.students.partials.para-quantity-modal')
        @include('schoolmanagement::pages.students.partials.leave-modal')
        @include('schoolmanagement::pages.students.partials.status-modal')
    @endcan

    @can('school_fee.set')
        @include('schoolmanagement::pages.fees.partials.fee-modal')
    @endcan

    @push('scripts')
    <script>
    const studentDt = new SchoolDatatable({
        url: '{{ route('school.students.data') }}',
        tableId: 'school-student-dt',
        bodyId: 'school-student-dt-body',
        paginationId: 'school-student-dt-pagination',
        columns: ['student_name','father_name','admission_no','campus_name','class_name','phone_no','monthly_fee','para_quantity','status'],
        renderRow: (item) => {
            const e = SchoolDatatable.e;
            const statusLabel = item.status
                ? '<span class="badge badge-success">{{ bi('Active') }}</span>'
                : '<span class="badge badge-default">{{ bi('Inactive') }}</span>';
            const statusDetail = JSON.stringify({ id: item.id, name: item.student_name, status: !!item.status }).replace(/'/g, '&#39;');
            const statusBadge = @can('school_student.edit')
                `<button type="button" class="btn btn-default btn-xs" title="{{ bi('Change Status') }}" onclick='window.dispatchEvent(new CustomEvent("open-status-modal", { detail: ${statusDetail} }))'>${statusLabel} <iconify-icon icon="lucide:pencil" width="12" aria-hidden="true"></iconify-icon></button>`;
            @else
                statusLabel;
            @endcan
            const paraValue = (item.para_quantity !== null && item.para_quantity !== undefined) ? item.para_quantity : '-';
            const detail = JSON.stringify({ id: item.id, name: item.student_name, value: item.para_quantity ?? null }).replace(/'/g, '&#39;');
            const paraCell = @can('school_student.edit')
                `<button type="button" class="btn btn-default btn-xs" title="{{ bi('Update Para Quantity') }}" onclick='window.dispatchEvent(new CustomEvent("open-para-quantity-modal", { detail: ${detail} }))'>${paraValue} <iconify-icon icon="lucide:pencil" width="12" aria-hidden="true"></iconify-icon></button>`;
            @else
                `${paraValue}`;
            @endcan
            const feeText = Number(item.monthly_fee).toLocaleString('en-US')
                + (item.food_charges ? ` + ${Number(item.food_charges).toLocaleString('en-US')} {{ bi('Food') }}` : '');
            const feeDetail = JSON.stringify({ ids: [item.id], name: item.student_name, fee: item.monthly_fee, food: item.food_charges }).replace(/'/g, '&#39;');
            const feeCell = @can('school_fee.set')
                `<button type="button" class="btn btn-default btn-xs" title="{{ bi('Edit Fee') }}" onclick='window.dispatchEvent(new CustomEvent("open-fee-modal", { detail: ${feeDetail} }))'>${feeText} <iconify-icon icon="lucide:pencil" width="12" aria-hidden="true"></iconify-icon></button>`;
            @else
                `${feeText}`;
            @endcan
            let actions = SchoolDatatable.actions({
                @can('school_student.view')
                viewUrl: `{{ url('admin/school/students') }}/${item.id}`,
                @endcan
                @can('school_student.edit')
                canEdit: true,
                editUrl: `{{ url('admin/school/students') }}/${item.id}/edit`,
                @endcan
                @can('school_student.delete')
                canDelete: true,
                deleteUrl: `{{ url('admin/school/students') }}/${item.id}`,
                deleteConfirm: '{{ bi('Delete this student?') }}',
                @endcan
            });
            @can('school_fee.collect')
            actions = actions.replace('</div>', `<a href="{{ route('school.fees.create') }}?student=${Number(item.id)}" class="btn btn-success btn-xs" title="{{ bi('Collect Fee') }}" aria-label="{{ bi('Collect Fee') }}"><iconify-icon icon="lucide:wallet" width="14" aria-hidden="true"></iconify-icon></a></div>`);
            @endcan
            @can('school_student.edit')
            actions = actions.replace('</div>', `<button type="button" class="btn btn-default btn-xs" title="{{ bi('Record Leaving') }}" aria-label="{{ bi('Record Leaving') }}" onclick='window.dispatchEvent(new CustomEvent("open-leave-modal", { detail: ${detail} }))'><iconify-icon icon="lucide:log-out" width="14" aria-hidden="true"></iconify-icon></button></div>`);
            @endcan
            return `<tr class="border-b border-gray-100 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                <td class="px-3 py-1.5 font-medium">${e(item.student_name)}</td>
                <td class="px-3 py-1.5">${e(item.father_name)}</td>
                <td class="px-3 py-1.5 text-gray-500">${e(item.admission_no)}</td>
                <td class="px-3 py-1.5">${e(item.campus_name)}</td>
                <td class="px-3 py-1.5">${e(item.class_name)}</td>
                <td class="px-3 py-1.5 ltr">${e(item.phone_no)}</td>
                <td class="px-3 py-1.5 tabular-nums">${feeCell}</td>
                <td class="px-3 py-1.5">${paraCell}</td>
                <td class="px-3 py-1.5">${statusBadge}</td>
                <td class="px-3 py-1.5">${actions}</td>
            </tr>`;
        },
    });
    window.__currentDt = studentDt;
    studentDt.bindSearch('dt-search');
    studentDt.bindFilter('dt-campus', 'campus');
    studentDt.bindFilter('dt-department', 'department');
    studentDt.bindFilter('dt-class', 'class');
    studentDt.bindFilter('dt-status', 'status');
    studentDt.init();
    </script>
    @endpush

</x-layouts.backend-layout>
