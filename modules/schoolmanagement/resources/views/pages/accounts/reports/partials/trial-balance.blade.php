@php $m = fn ($v) => (float) $v > 0 ? number_format((float) $v, 2) : ''; @endphp
<table class="w-full text-sm text-start">
    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
        <tr>
            <th class="px-2 py-2">{{ bi('Code') }}</th>
            <th class="px-2 py-2">{{ bi('Account') }}</th>
            <th class="px-2 py-2 num text-end">{{ bi('Debit') }}</th>
            <th class="px-2 py-2 num text-end">{{ bi('Credit') }}</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($report['rows'] as $row)
            <tr class="border-b border-gray-100 dark:border-gray-700">
                <td class="px-2 py-1 ltr text-gray-500">{{ $row['account']->code }}</td>
                <td class="px-2 py-1">{{ $row['account']->name }}</td>
                <td class="px-2 py-1 num text-end tabular-nums">{{ $m($row['debit']) }}</td>
                <td class="px-2 py-1 num text-end tabular-nums">{{ $m($row['credit']) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="px-2 py-4 text-center text-gray-500">{{ bi('No records found.') }}</td></tr>
        @endforelse
    </tbody>
    <tfoot>
        @php $ok = abs($report['total_debit'] - $report['total_credit']) < 0.01; @endphp
        <tr class="totals font-semibold bg-gray-50 dark:bg-white/5">
            <td class="px-2 py-2" colspan="2">
                {{ bi('Total') }}
                <span class="{{ $ok ? 'text-emerald-700 badge-pass' : 'text-red-600 badge-fail' }}">— {{ $ok ? bi('Balanced') : bi('Not balanced') }}</span>
            </td>
            <td class="px-2 py-2 num text-end tabular-nums">{{ number_format($report['total_debit'], 2) }}</td>
            <td class="px-2 py-2 num text-end tabular-nums">{{ number_format($report['total_credit'], 2) }}</td>
        </tr>
    </tfoot>
</table>
