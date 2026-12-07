@php
    $m = fn ($v) => number_format((float) $v, 2);
    $side = fn ($v) => $v >= 0 ? bi('Dr') : bi('Cr');
    $typeLabels = ['receipt' => bi('Receipt Voucher'), 'payment' => bi('Payment Voucher'), 'journal' => bi('Journal Voucher')];
@endphp
@if (! $ledger)
    <p class="py-6 text-center text-sm text-gray-500">{{ bi('Choose an account.') }}</p>
@else
    <table class="w-full text-sm text-start">
        <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
            <tr>
                <th class="px-2 py-2">{{ bi('Date') }}</th>
                <th class="px-2 py-2">{{ bi('Voucher No.') }}</th>
                <th class="px-2 py-2">{{ bi('Details') }}</th>
                <th class="px-2 py-2 num text-end">{{ bi('Debit') }}</th>
                <th class="px-2 py-2 num text-end">{{ bi('Credit') }}</th>
                <th class="px-2 py-2 num text-end">{{ bi('Balance') }}</th>
            </tr>
        </thead>
        <tbody>
            <tr class="border-b border-gray-100 dark:border-gray-700 font-semibold">
                <td class="px-2 py-1" colspan="5">{{ bi('Opening balance') }}</td>
                <td class="px-2 py-1 num text-end tabular-nums">{{ $m(abs($ledger['opening'])) }} {{ $side($ledger['opening']) }}</td>
            </tr>
            @forelse ($ledger['rows'] as $row)
                <tr class="border-b border-gray-100 dark:border-gray-700">
                    <td class="px-2 py-1 ltr whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($row->voucher_date)->format('d-m-Y') }}</td>
                    <td class="px-2 py-1 ltr"><a href="{{ route('school.accounts.vouchers.show', $row->v_id) }}" class="link" target="_blank" rel="noopener">{{ $row->voucher_no }}</a></td>
                    <td class="px-2 py-1">{{ $row->party }}@if ($row->party && ($row->description || $row->voucher_description)) — @endif{{ $row->description ?: $row->voucher_description }}</td>
                    <td class="px-2 py-1 num text-end tabular-nums">{{ (float) $row->debit > 0 ? $m($row->debit) : '' }}</td>
                    <td class="px-2 py-1 num text-end tabular-nums">{{ (float) $row->credit > 0 ? $m($row->credit) : '' }}</td>
                    <td class="px-2 py-1 num text-end tabular-nums">{{ $m(abs($row->running)) }} {{ $side($row->running) }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-2 py-4 text-center text-gray-500">{{ bi('No entries in this period.') }}</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="totals font-semibold bg-gray-50 dark:bg-white/5">
                <td class="px-2 py-2" colspan="3">{{ bi('Closing balance') }}</td>
                <td class="px-2 py-2 num text-end tabular-nums">{{ $m($ledger['total_debit']) }}</td>
                <td class="px-2 py-2 num text-end tabular-nums">{{ $m($ledger['total_credit']) }}</td>
                <td class="px-2 py-2 num text-end tabular-nums">{{ $m(abs($ledger['closing'])) }} {{ $side($ledger['closing']) }}</td>
            </tr>
        </tfoot>
    </table>
@endif
