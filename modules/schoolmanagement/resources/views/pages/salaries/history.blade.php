<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @php $money = fn ($v) => number_format((float) $v); @endphp

    <div class="flex flex-col gap-3">
        <x-card>
            <form method="GET" action="{{ route('school.salaries.history') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label class="form-label" for="hist-teacher">{{ bi('Teacher') }}</label>
                    <select id="hist-teacher" name="teacher_id" class="form-control">
                        <option value="">{{ bi('All Teachers') }}</option>
                        @foreach ($teachers as $t)
                            <option value="{{ $t->id }}" @selected($teacherId === $t->id)>{{ $t->user?->full_name ?? $t->employee_id }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="hist-month">{{ bi('Month') }}</label>
                    <input id="hist-month" type="month" name="month" class="form-control" value="{{ $month }}">
                </div>
                <button type="submit" class="btn btn-primary">{{ bi('Show') }}</button>
            </form>
        </x-card>

        <x-card>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                        <tr>
                            <th class="px-3 py-2">{{ bi('Month') }}</th>
                            <th class="px-3 py-2">{{ bi('Teacher') }}</th>
                            <th class="px-3 py-2 text-end">{{ bi('Basic Salary') }}</th>
                            <th class="px-3 py-2 text-end">{{ bi('Allowances') }}</th>
                            <th class="px-3 py-2 text-end">{{ bi('Deductions') }}</th>
                            <th class="px-3 py-2 text-end">{{ bi('Net') }}</th>
                            <th class="px-3 py-2">{{ bi('Paid On') }}</th>
                            <th class="px-3 py-2">{{ bi('Payment Method') }}</th>
                            <th class="px-3 py-2">{{ bi('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payments as $p)
                            <tr class="border-b border-gray-100 dark:border-gray-700">
                                <td class="px-3 py-1 ltr">{{ $p->month }}</td>
                                <td class="px-3 py-1">{{ $p->teacher?->user?->full_name ?? $p->teacher?->employee_id }}</td>
                                <td class="px-3 py-1 text-end tabular-nums">{{ $money($p->basic) }}</td>
                                <td class="px-3 py-1 text-end tabular-nums">{{ $money($p->allowances) }}</td>
                                <td class="px-3 py-1 text-end tabular-nums">{{ $money($p->deductions) }}</td>
                                <td class="px-3 py-1 text-end font-semibold tabular-nums">{{ $money($p->net) }}</td>
                                <td class="px-3 py-1 ltr">{{ $p->paid_on->format('d-m-Y') }}</td>
                                <td class="px-3 py-1">{{ $methods[$p->method] ?? $p->method }}</td>
                                <td class="px-3 py-1">
                                    <a target="_blank" rel="noopener" href="{{ route('school.salaries.slip', $p->id) }}" class="btn btn-default btn-xs">
                                        <iconify-icon icon="lucide:printer" width="14" aria-hidden="true"></iconify-icon>
                                        {{ bi('Salary Slip') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-3 py-6 text-center text-gray-500">{{ bi('No records found.') }}</td></tr>
                        @endforelse
                    </tbody>
                    @if ($payments->isNotEmpty())
                        <tfoot>
                            <tr class="font-semibold">
                                <td colspan="5" class="px-3 py-2">{{ bi('Total') }}</td>
                                <td class="px-3 py-2 text-end tabular-nums">{{ $money($payments->getCollection()->sum('net')) }}</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <div class="mt-3">{{ $payments->links() }}</div>
        </x-card>
    </div>
</x-layouts.backend-layout>
