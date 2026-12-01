<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @php
        $money = fn ($v) => number_format((float) $v, 0);
        $methodLabels = ['cash' => bi('Cash'), 'bank_transfer' => bi('Bank Transfer'), 'cheque' => bi('Cheque')];
        $cards = [
            ['label' => bi("Today's collection"), 'value' => $money($stats['today_collection']), 'icon' => 'lucide:hand-coins', 'tint' => 'bg-emerald-100 text-emerald-700'],
            ['label' => bi('This Month Collection'), 'value' => $money($stats['this_month_collection']), 'icon' => 'lucide:banknote', 'tint' => 'bg-sky-100 text-sky-700'],
            ['label' => bi('Pending Monthly Dues'), 'value' => $stats['pending_dues'], 'icon' => 'lucide:circle-alert', 'tint' => 'bg-rose-100 text-rose-700'],
            ['label' => bi('Receipts'), 'value' => number_format($stats['total_payments']), 'icon' => 'lucide:receipt', 'tint' => 'bg-violet-100 text-violet-700'],
        ];
    @endphp

    <div class="flex flex-col gap-4">
        <section aria-label="{{ __('Statistics') }}" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            @foreach ($cards as $card)
                <div class="info-card flex items-center gap-3 p-4">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full {{ $card['tint'] }}">
                        <iconify-icon icon="{{ $card['icon'] }}" width="22" aria-hidden="true"></iconify-icon>
                    </span>
                    <span class="flex min-w-0 flex-col">
                        <span class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white">{{ $card['value'] }}</span>
                        <span class="truncate text-sm text-gray-500 dark:text-gray-400">{{ $card['label'] }}</span>
                    </span>
                </div>
            @endforeach
        </section>

        <x-card>
            <form method="GET" action="{{ route('school.fees.index') }}" class="mb-3 flex flex-wrap items-end gap-2">
                <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control w-full sm:w-72"
                       placeholder="{{ bi('Receipt no., student, admission no.') }}" aria-label="{{ bi('Search') }}">
                <input type="month" name="month" value="{{ $filters['month'] ?? '' }}" class="form-control w-44" aria-label="{{ bi('Month') }}">
                <select name="state" class="form-control w-40" aria-label="{{ bi('Status') }}">
                    <option value="">{{ bi('All') }}</option>
                    <option value="active" @selected(($filters['state'] ?? '') === 'active')>{{ bi('Valid') }}</option>
                    <option value="cancelled" @selected(($filters['state'] ?? '') === 'cancelled')>{{ bi('Cancelled') }}</option>
                </select>
                @if ($campuses->isNotEmpty())
                    <select name="campus" class="form-control w-44" aria-label="{{ bi('All Campuses') }}">
                        <option value="">{{ bi('All Campuses') }}</option>
                        @foreach ($campuses as $c)
                            <option value="{{ $c->id }}" @selected((string) ($filters['campus'] ?? '') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                @endif
                <button type="submit" class="btn btn-primary">{{ bi('Show') }}</button>
                @can('school_fee.collect')
                    <a href="{{ route('school.fees.create') }}" class="btn btn-success ms-auto">
                        <iconify-icon icon="lucide:plus" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('Collect Fee') }}
                    </a>
                @endcan
            </form>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                        <tr>
                            <th class="px-3 py-2">{{ bi('Receipt No.') }}</th>
                            <th class="px-3 py-2">{{ bi('Date') }}</th>
                            <th class="px-3 py-2">{{ bi('Student') }}</th>
                            <th class="px-3 py-2">{{ bi('Months') }}</th>
                            <th class="px-3 py-2 text-end">{{ bi('Paid') }}</th>
                            <th class="px-3 py-2">{{ bi('Payment Method') }}</th>
                            <th class="px-3 py-2">{{ bi('Received by') }}</th>
                            <th class="px-3 py-2">{{ bi('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($receipts as $receipt)
                            <tr class="border-b border-gray-100 dark:border-gray-700 {{ $receipt->isCancelled() ? 'opacity-60' : '' }}">
                                <td class="px-3 py-1.5 ltr font-medium">
                                    {{ $receipt->receipt_no }}
                                    @if ($receipt->isCancelled())
                                        <span class="badge badge-danger ms-1">{{ bi('Cancelled') }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-1.5 ltr whitespace-nowrap">{{ $receipt->payment_date->format('d-m-Y') }}</td>
                                <td class="px-3 py-1.5">
                                    <div class="font-medium">{{ $receipt->student?->student_name }}</div>
                                    <div class="text-xs text-gray-500">{{ $receipt->student?->schoolClass?->name }} · <span class="ltr">{{ $receipt->student?->admission_no }}</span></div>
                                </td>
                                <td class="px-3 py-1.5 text-xs">
                                    {{ $receipt->lines->map(fn ($l) => $l->fee_month->locale(app()->getLocale())->translatedFormat('M Y'))->implode('، ') }}
                                </td>
                                <td class="px-3 py-1.5 text-end font-semibold tabular-nums">{{ $money($receipt->amount_paid) }}</td>
                                <td class="px-3 py-1.5">{{ $methodLabels[$receipt->payment_method] ?? $receipt->payment_method }}</td>
                                <td class="px-3 py-1.5">{{ $receipt->collectedBy?->full_name }}</td>
                                <td class="px-3 py-1.5">
                                    <a href="{{ route('school.fees.receipt', $receipt->id) }}" target="_blank" rel="noopener" class="btn btn-default btn-xs">
                                        <iconify-icon icon="lucide:printer" width="14" aria-hidden="true"></iconify-icon>
                                        {{ bi('Receipt') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-3 py-8 text-center text-gray-500">{{ bi('No records found.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $receipts->links() }}</div>
        </x-card>
    </div>
</x-layouts.backend-layout>
