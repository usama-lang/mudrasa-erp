@php $m = fn ($v) => number_format((float) $v, 2); @endphp
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    @foreach ([['income', bi('Income'), 'total_income'], ['expense', bi('Expenses'), 'total_expense']] as [$key, $label, $totalKey])
        <table class="w-full text-sm text-start">
            <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                <tr><th class="px-2 py-2" colspan="2">{{ $label }}</th></tr>
            </thead>
            <tbody>
                @forelse ($report[$key] as $row)
                    <tr class="border-b border-gray-100 dark:border-gray-700">
                        <td class="px-2 py-1">{{ $row['account']->name }}</td>
                        <td class="px-2 py-1 num text-end tabular-nums">{{ $m($row['amount']) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="px-2 py-3 text-center text-gray-500">—</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr class="totals font-semibold bg-gray-50 dark:bg-white/5">
                    <td class="px-2 py-2">{{ bi('Total') }} {{ $label }}</td>
                    <td class="px-2 py-2 num text-end tabular-nums">{{ $m($report[$totalKey]) }}</td>
                </tr>
            </tfoot>
        </table>
    @endforeach
</div>
<p class="mt-3 rounded-lg px-3 py-2 text-center text-base font-bold {{ $report['surplus'] >= 0 ? 'bg-emerald-50 text-emerald-700 badge-pass' : 'bg-red-50 text-red-700 badge-fail' }}">
    {{ $report['surplus'] >= 0 ? bi('Surplus') : bi('Deficit') }}: <span class="tabular-nums">{{ $m(abs($report['surplus'])) }}</span>
</p>
