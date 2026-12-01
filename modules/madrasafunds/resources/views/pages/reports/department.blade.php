<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">

    <x-card>
        @include('madrasafunds::pages.reports.partials.filters', [
            'action' => route('admin.madrasafunds.reports.department'),
            'show'   => ['fund', 'fund_type', 'dates'],
        ])

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs uppercase">
                    <tr>
                        <th class="px-3 py-1.5">{{ mf_bi('Department') }}</th>
                        <th class="px-3 py-1.5 text-end">{{ mf_bi('Total Receipts') }}</th>
                        <th class="px-3 py-1.5 text-end">{{ mf_bi('Total Amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-700">
                            <td class="px-3 py-1.5 font-medium text-gray-900 dark:text-white">{{ $row->department?->name ?? '—' }}</td>
                            <td class="px-3 py-1.5 text-end text-gray-700 dark:text-gray-300">{{ number_format((int) $row->receipts) }}</td>
                            <td class="px-3 py-1.5 text-end text-gray-900 dark:text-white">PKR {{ number_format((float) $row->total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center py-8 text-gray-500">{{ mf_bi('No records found.') }}</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="bg-gray-50 dark:bg-gray-700/40 font-semibold">
                        <td class="px-3 py-1.5 text-gray-900 dark:text-white">{{ mf_bi('Grand Total') }}</td>
                        <td class="px-3 py-1.5 text-end text-gray-900 dark:text-white">{{ number_format($summary['count']) }}</td>
                        <td class="px-3 py-1.5 text-end text-gray-900 dark:text-white">PKR {{ number_format($summary['total'], 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-card>

</x-layouts.backend-layout>
