<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">

    <x-card>
        @include('madrasafunds::pages.reports.partials.filters', [
            'action' => route('admin.madrasafunds.reports.consolidated'),
            'show'   => ['fund', 'fund_type', 'department', 'dates'],
        ])

        <div class="flex flex-wrap gap-6 mb-4 text-sm">
            <div><span class="text-gray-500">{{ mf_bi('Total Receipts') }}:</span> <span class="font-semibold text-gray-900 dark:text-white">{{ number_format($summary['count']) }}</span></div>
            <div><span class="text-gray-500">{{ mf_bi('Total Amount') }}:</span> <span class="font-semibold text-gray-900 dark:text-white">PKR {{ number_format($summary['total'], 2) }}</span></div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-start">
                <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs uppercase">
                    <tr>
                        <th class="px-3 py-1.5">{{ mf_bi('Receipt No.') }}</th>
                        <th class="px-3 py-1.5">{{ mf_bi('Date') }}</th>
                        <th class="px-3 py-1.5">{{ mf_bi('Fund') }}</th>
                        <th class="px-3 py-1.5">{{ mf_bi('Department') }}</th>
                        <th class="px-3 py-1.5">{{ mf_bi('Donor Name') }}</th>
                        <th class="px-3 py-1.5 text-end">{{ mf_bi('Amount') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receipts as $receipt)
                        <tr class="border-b border-gray-100 dark:border-gray-700">
                            <td class="px-3 py-1.5 font-mono text-gray-900 dark:text-white">
                                <a href="{{ route('admin.madrasafunds.receipts.show', $receipt) }}" class="text-primary hover:underline">{{ $receipt->receipt_number }}</a>
                            </td>
                            <td class="px-3 py-1.5 text-gray-500">{{ $receipt->receipt_date?->format('Y-m-d') }}</td>
                            <td class="px-3 py-1.5 text-gray-700 dark:text-gray-300">{{ $receipt->fund?->name ?? '—' }}</td>
                            <td class="px-3 py-1.5 text-gray-500">{{ $receipt->department?->name ?? '—' }}</td>
                            <td class="px-3 py-1.5 text-gray-700 dark:text-gray-300">{{ $receipt->student?->name ?? $receipt->donor_name ?? '—' }}</td>
                            <td class="px-3 py-1.5 text-end text-gray-900 dark:text-white">PKR {{ number_format((float) $receipt->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-8 text-gray-500">{{ mf_bi('No records found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $receipts->links() }}</div>
    </x-card>

</x-layouts.backend-layout>
