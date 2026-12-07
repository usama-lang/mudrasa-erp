<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @php
        $money = fn ($v) => number_format((float) $v, 0);
        $typeLabels = ['receipt' => bi('Receipt Voucher'), 'payment' => bi('Payment Voucher'), 'journal' => bi('Journal Voucher')];
        $typeBadge = ['receipt' => 'badge-success', 'payment' => 'badge-danger', 'journal' => 'badge-info'];
        $cards = [
            ['label' => bi('Cash in Hand'), 'value' => $overview['cash'], 'icon' => 'lucide:banknote', 'tint' => 'bg-emerald-100 text-emerald-700'],
            ['label' => bi('Bank Balance'), 'value' => $overview['bank'], 'icon' => 'lucide:landmark', 'tint' => 'bg-sky-100 text-sky-700'],
            ['label' => bi('Income this month'), 'value' => $overview['month_income'], 'icon' => 'lucide:trending-up', 'tint' => 'bg-violet-100 text-violet-700'],
            ['label' => bi('Expense this month'), 'value' => $overview['month_expense'], 'icon' => 'lucide:trending-down', 'tint' => 'bg-rose-100 text-rose-700'],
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
                        <span class="text-2xl font-bold tabular-nums {{ $card['value'] < 0 ? 'text-red-600' : 'text-gray-900 dark:text-white' }}">{{ $money($card['value']) }}</span>
                        <span class="truncate text-sm text-gray-500 dark:text-gray-400">{{ $card['label'] }}</span>
                    </span>
                </div>
            @endforeach
        </section>

        @can('school_accounts.entry')
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('school.accounts.vouchers.create', ['type' => 'receipt']) }}" class="btn btn-success">
                    <iconify-icon icon="lucide:arrow-down-to-line" width="16" aria-hidden="true"></iconify-icon>{{ bi('Receipt Voucher') }}
                </a>
                <a href="{{ route('school.accounts.vouchers.create', ['type' => 'payment']) }}" class="btn btn-danger">
                    <iconify-icon icon="lucide:arrow-up-from-line" width="16" aria-hidden="true"></iconify-icon>{{ bi('Payment Voucher') }}
                </a>
                <a href="{{ route('school.accounts.vouchers.create', ['type' => 'journal']) }}" class="btn btn-default">
                    <iconify-icon icon="lucide:arrow-left-right" width="16" aria-hidden="true"></iconify-icon>{{ bi('Journal Voucher') }}
                </a>
            </div>
        @endcan

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
            {{-- Day book --}}
            <x-card class="xl:col-span-2">
                <h2 class="mb-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ bi('Day Book') }}</h2>
                <form method="GET" action="{{ route('school.accounts.vouchers.index') }}" class="mb-3 flex flex-wrap items-end gap-2">
                    <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control w-full sm:w-56" placeholder="{{ bi('Voucher no., party, description') }}" aria-label="{{ bi('Search') }}">
                    <input type="date" name="from" value="{{ $filters['from'] }}" class="form-control w-40" aria-label="{{ bi('From') }}">
                    <input type="date" name="to" value="{{ $filters['to'] }}" class="form-control w-40" aria-label="{{ bi('To') }}">
                    <select name="type" class="form-control w-40" aria-label="{{ bi('Voucher Type') }}">
                        <option value="">{{ bi('All') }}</option>
                        @foreach ($typeLabels as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select name="fund" class="form-control w-40" aria-label="{{ bi('Fund') }}">
                        <option value="">{{ bi('All funds') }}</option>
                        @foreach ($fundOptions as $f)
                            <option value="{{ $f->id }}" @selected((string) ($filters['fund'] ?? '') === (string) $f->id)>{{ $f->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary">{{ bi('Show') }}</button>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-start">
                        <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                            <tr>
                                <th class="px-3 py-2">{{ bi('Voucher No.') }}</th>
                                <th class="px-3 py-2">{{ bi('Date') }}</th>
                                <th class="px-3 py-2">{{ bi('Party') }} / {{ bi('Description') }}</th>
                                <th class="px-3 py-2">{{ bi('Fund') }}</th>
                                <th class="px-3 py-2 text-end">{{ bi('Amount') }}</th>
                                <th class="px-3 py-2"><span class="sr-only">{{ bi('Actions') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($vouchers as $v)
                                <tr class="border-b border-gray-100 dark:border-gray-700 {{ $v->isCancelled() ? 'opacity-50' : '' }}">
                                    <td class="px-3 py-1.5">
                                        <span class="ltr font-medium">{{ $v->voucher_no }}</span>
                                        <span class="badge {{ $typeBadge[$v->type] }} ms-1">{{ $typeLabels[$v->type] }}</span>
                                        @if ($v->isCancelled())
                                            <span class="badge badge-danger ms-1">{{ bi('Cancelled') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-1.5 ltr whitespace-nowrap">{{ $v->date->format('d-m-Y') }}</td>
                                    <td class="px-3 py-1.5">
                                        <div class="font-medium">{{ $v->party }}</div>
                                        <div class="max-w-xs truncate text-xs text-gray-500">{{ $v->description }}</div>
                                    </td>
                                    <td class="px-3 py-1.5">{{ $v->fund?->name }}</td>
                                    <td class="px-3 py-1.5 text-end font-semibold tabular-nums">{{ $money($v->amount) }}</td>
                                    <td class="px-3 py-1.5">
                                        <a href="{{ route('school.accounts.vouchers.show', $v->id) }}" target="_blank" rel="noopener" class="btn btn-default btn-xs" title="{{ bi('Print') }}" aria-label="{{ bi('Print') }} {{ $v->voucher_no }}">
                                            <iconify-icon icon="lucide:printer" width="14" aria-hidden="true"></iconify-icon>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-3 py-8 text-center text-gray-500">{{ bi('No records found.') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3">{{ $vouchers->links() }}</div>
            </x-card>

            {{-- Fund balances --}}
            <x-card>
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ bi('Fund balances') }} <span class="font-normal text-gray-400 ltr">{{ now()->format('Y') }}</span></h2>
                    <a href="{{ route('school.accounts.reports.funds') }}" class="link text-xs">{{ bi('Fund Statement') }}</a>
                </div>
                <ul class="flex flex-col divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($funds as $row)
                        <li class="flex items-center justify-between gap-2 py-1.5">
                            <span class="flex items-center gap-1.5">
                                {{ $row['fund']->name }}
                                @if ($row['fund']->is_restricted)
                                    <span class="badge badge-warning">{{ bi('Restricted') }}</span>
                                @endif
                            </span>
                            <span class="font-semibold tabular-nums {{ $row['closing'] < 0 ? 'text-red-600' : '' }}">{{ $money($row['closing']) }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-card>
        </div>
    </div>
</x-layouts.backend-layout>
