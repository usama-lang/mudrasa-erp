<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @php $money = fn ($v) => number_format((float) $v); @endphp

    <div class="flex flex-col gap-3">
        <x-card>
            <div class="flex flex-wrap items-end justify-between gap-2">
                <form method="GET" action="{{ route('school.salaries.index') }}" class="flex items-end gap-2">
                    <div>
                        <label class="form-label" for="sal-month">{{ bi('Month') }}</label>
                        <input id="sal-month" type="month" name="month" class="form-control" value="{{ $month }}" onchange="this.form.submit()">
                    </div>
                </form>
                <div class="flex flex-wrap gap-2 text-sm">
                    <span class="badge">{{ bi('Total salaries') }}: <span class="tabular-nums">{{ $money($totals['due']) }}</span></span>
                    <span class="badge badge-success">{{ bi('Paid') }}: <span class="tabular-nums">{{ $money($totals['paid']) }}</span></span>
                    <span class="badge badge-warning">{{ bi('Pending') }}: <span class="tabular-nums">{{ $totals['pending'] }}</span></span>
                    @can('school_salary.view')
                        <a href="{{ route('school.salaries.history', ['month' => $month]) }}" class="btn btn-default btn-sm">
                            <iconify-icon icon="lucide:history" width="14" aria-hidden="true"></iconify-icon>
                            {{ bi('Salary History') }}
                        </a>
                    @endcan
                </div>
            </div>
        </x-card>

        <x-card>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                        <tr>
                            <th class="px-2 py-2">{{ bi('Teacher') }}</th>
                            <th class="px-2 py-2 text-end">{{ bi('Basic Salary') }}</th>
                            <th class="px-2 py-2">{{ bi('Allowances') }}</th>
                            <th class="px-2 py-2">{{ bi('Deductions') }}</th>
                            <th class="px-2 py-2">{{ bi('Payment Method') }}</th>
                            <th class="px-2 py-2">{{ bi('Remarks') }}</th>
                            <th class="px-2 py-2 text-end">{{ bi('Net') }}</th>
                            <th class="px-2 py-2">{{ bi('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sheet as $row)
                            @php $t = $row['teacher']; $p = $row['payment']; $formId = 'pay-' . $t->id; @endphp
                            <tr class="border-b border-gray-100 dark:border-gray-700 {{ $p ? 'bg-emerald-50/50 dark:bg-emerald-500/5' : '' }}"
                                @unless ($p) x-data="{ allowances: 0, deductions: 0, basic: {{ (float) $t->salary }} }" @endunless>
                                <td class="px-2 py-1 whitespace-nowrap">
                                    <div class="font-medium">{{ $t->user?->full_name ?? $t->employee_id }}</div>
                                    <div class="text-xs text-gray-500">{{ $t->designation }} · <span class="ltr">{{ $t->employee_id }}</span></div>
                                </td>
                                <td class="px-2 py-1 text-end tabular-nums">{{ $money($p?->basic ?? $t->salary) }}</td>
                                @if ($p)
                                    <td class="px-2 py-1 tabular-nums">{{ $money($p->allowances) }}</td>
                                    <td class="px-2 py-1 tabular-nums">{{ $money($p->deductions) }}</td>
                                    <td class="px-2 py-1">{{ $methods[$p->method] ?? $p->method }}</td>
                                    <td class="px-2 py-1">{{ $p->remarks }}</td>
                                    <td class="px-2 py-1 text-end font-semibold tabular-nums">{{ $money($p->net) }}</td>
                                    <td class="px-2 py-1">
                                        <div class="flex gap-1">
                                            <span class="badge badge-success">{{ bi('Paid') }} <span class="ltr">{{ $p->paid_on->format('d-m') }}</span></span>
                                            <a target="_blank" rel="noopener" href="{{ route('school.salaries.slip', $p->id) }}" class="btn btn-default btn-xs" title="{{ bi('Salary Slip') }}" aria-label="{{ bi('Salary Slip') }}">
                                                <iconify-icon icon="lucide:printer" width="14" aria-hidden="true"></iconify-icon>
                                            </a>
                                            <form method="POST" action="{{ route('school.salaries.destroy', $p->id) }}" onsubmit="return confirm('{{ bi('Cancel this salary payment?') }}')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-xs" title="{{ bi('Cancel payment') }}" aria-label="{{ bi('Cancel payment') }}">
                                                    <iconify-icon icon="lucide:undo-2" width="14" aria-hidden="true"></iconify-icon>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                @else
                                    <td class="px-2 py-1">
                                        <input form="{{ $formId }}" type="number" name="allowances" min="0" step="1" x-model.number="allowances"
                                               class="form-control !h-8 w-24 ltr" aria-label="{{ bi('Allowances') }}: {{ $t->user?->full_name }}">
                                    </td>
                                    <td class="px-2 py-1">
                                        <input form="{{ $formId }}" type="number" name="deductions" min="0" step="1" x-model.number="deductions"
                                               class="form-control !h-8 w-24 ltr" aria-label="{{ bi('Deductions') }}: {{ $t->user?->full_name }}">
                                    </td>
                                    <td class="px-2 py-1">
                                        <select form="{{ $formId }}" name="method" class="form-control !h-8 text-xs" aria-label="{{ bi('Payment Method') }}">
                                            @foreach ($methods as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-2 py-1">
                                        <input form="{{ $formId }}" type="text" name="remarks" maxlength="255" class="form-control !h-8 text-xs w-32" aria-label="{{ bi('Remarks') }}">
                                    </td>
                                    <td class="px-2 py-1 text-end font-semibold tabular-nums" x-text="Math.max(0, basic + (allowances || 0) - (deductions || 0)).toLocaleString('en-US')"></td>
                                    <td class="px-2 py-1">
                                        <form id="{{ $formId }}" method="POST" action="{{ route('school.salaries.pay', $t->id) }}"
                                              onsubmit="return confirm('{{ bi('Pay this salary?') }}')">
                                            @csrf
                                            <input type="hidden" name="month" value="{{ $month }}">
                                            <input type="hidden" name="paid_on" value="{{ now()->toDateString() }}">
                                            <button type="submit" class="btn btn-success btn-xs">
                                                <iconify-icon icon="lucide:hand-coins" width="14" aria-hidden="true"></iconify-icon>
                                                {{ bi('Pay') }}
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-3 py-6 text-center text-gray-500">{{ bi('No records found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>
    </div>
</x-layouts.backend-layout>
