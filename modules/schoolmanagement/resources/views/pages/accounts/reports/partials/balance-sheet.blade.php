@php $m = fn ($v) => number_format((float) $v, 2); @endphp
<div class="grid grid-cols-1 gap-4 md:grid-cols-2">
    <table class="w-full text-sm text-start">
        <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
            <tr><th class="px-2 py-2" colspan="2">{{ bi('Assets') }}</th></tr>
        </thead>
        <tbody>
            @forelse ($report['assets'] as $row)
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
                <td class="px-2 py-2">{{ bi('Total Assets') }}</td>
                <td class="px-2 py-2 num text-end tabular-nums">{{ $m($report['total_assets']) }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="w-full text-sm text-start">
        <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
            <tr><th class="px-2 py-2" colspan="2">{{ bi('Liabilities') }}</th></tr>
        </thead>
        <tbody>
            @foreach ($report['liabilities'] as $row)
                <tr class="border-b border-gray-100 dark:border-gray-700">
                    <td class="px-2 py-1">{{ $row['account']->name }}</td>
                    <td class="px-2 py-1 num text-end tabular-nums">{{ $m($row['amount']) }}</td>
                </tr>
            @endforeach
            <tr class="border-b border-gray-100 dark:border-gray-700 font-semibold">
                <td class="px-2 py-1">{{ bi('Total Liabilities') }}</td>
                <td class="px-2 py-1 num text-end tabular-nums">{{ $m($report['total_liabilities']) }}</td>
            </tr>
            <tr class="bg-gray-50 text-xs text-gray-600 dark:bg-gray-700 dark:text-gray-300"><th class="px-2 py-2 text-start" colspan="2">{{ bi('Capital & Funds') }}</th></tr>
            @foreach ($report['equity'] as $row)
                <tr class="border-b border-gray-100 dark:border-gray-700">
                    <td class="px-2 py-1">{{ $row['account']->name }}</td>
                    <td class="px-2 py-1 num text-end tabular-nums">{{ $m($row['amount']) }}</td>
                </tr>
            @endforeach
            <tr class="border-b border-gray-100 dark:border-gray-700">
                <td class="px-2 py-1">{{ bi('Accumulated surplus') }}</td>
                <td class="px-2 py-1 num text-end tabular-nums">{{ $m($report['surplus']) }}</td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="totals font-semibold bg-gray-50 dark:bg-white/5">
                <td class="px-2 py-2">{{ bi('Total Liabilities & Funds') }}</td>
                <td class="px-2 py-2 num text-end tabular-nums">{{ $m($report['total_liabilities'] + $report['total_equity']) }}</td>
            </tr>
        </tfoot>
    </table>
</div>
<p class="mt-3 text-center text-sm font-semibold {{ $report['balanced'] ? 'text-emerald-700 badge-pass' : 'text-red-600 badge-fail' }}">
    {{ $report['balanced'] ? bi('Balanced') : bi('Not balanced') }}
</p>
