<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @php
        $canSet = auth()->user()->can('school_fee.set');
        $hasFood = $rows->contains('pays_food', true);
        $money = fn ($v) => number_format((float) $v, 0);
        $expected = (float) $rows->sum(fn ($r) => $r['fee'] + $r['food']);
    @endphp

    <div class="flex flex-col gap-4"
         x-data="{
             rows: {{ \Illuminate\Support\Js::from($rows->values()) }},
             expense: {{ (float) $expense }},
             money(v) { return Math.round(v).toLocaleString('en-US'); },
             sum(key) { return this.rows.reduce((total, row) => total + row[key], 0); },
             get expected() { return this.sum('fee') + this.sum('food'); },
             edit(row) { this.$dispatch('open-fee-modal', { ids: [row.id], name: row.name, fee: row.fee, food: row.pays_food ? row.food : null }); },
             apply(saved) {
                 const byId = Object.fromEntries(saved.map(row => [row.id, row]));
                 this.rows = this.rows.map(row => byId[row.id] ?? row);
             }
         }"
         @fees-saved.window="apply($event.detail)">
        <section aria-label="{{ __('Statistics') }}" class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="info-card flex flex-col p-4">
                <span class="text-sm text-gray-500 dark:text-gray-400">{{ bi('Total monthly fees') }}</span>
                <span class="text-2xl font-bold tabular-nums text-gray-900 dark:text-white" x-text="money(expected)">{{ $money($expected) }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400">{{ bi('Students') }}: {{ $rows->count() }}</span>
            </div>
            <div class="info-card flex flex-col p-4">
                <span class="text-sm text-gray-500 dark:text-gray-400">{{ bi('Received for this month') }}</span>
                <span class="text-2xl font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ $money($rows->sum('paid')) }}</span>
                <span class="text-xs text-gray-500 dark:text-gray-400">{{ bi('Still due') }}: <span x-text="money(sum('remaining'))">{{ $money($rows->sum('remaining')) }}</span></span>
            </div>
            @if ($expense !== null)
                <div class="info-card flex flex-col p-4">
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ bi('Expense this month') }}</span>
                    <span class="text-2xl font-bold tabular-nums text-rose-700 dark:text-rose-400">{{ $money($expense) }}</span>
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ bi('From the accounts') }}</span>
                </div>
                <div class="info-card flex flex-col p-4">
                    <span class="text-sm text-gray-500 dark:text-gray-400">{{ bi('Left after expenses') }}</span>
                    <span class="text-2xl font-bold tabular-nums" :class="expected - expense < 0 ? 'text-rose-700 dark:text-rose-400' : 'text-gray-900 dark:text-white'"><bdi dir="ltr" x-text="money(expected - expense)">{{ $money($expected - $expense) }}</bdi></span>
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ bi('If every fee is received') }}</span>
                </div>
            @endif
        </section>

        <x-card>
            <form method="GET" action="{{ route('school.fees.sheet') }}" class="mb-3 flex flex-wrap items-end gap-2">
                @if ($campuses->isNotEmpty())
                    <div>
                        <label class="form-label" for="sheet-campus">{{ bi('Campus') }}</label>
                        <select id="sheet-campus" name="campus_id" class="form-control w-44">
                            <option value="">{{ bi('All Campuses') }}</option>
                            @foreach ($campuses as $id => $name)
                                <option value="{{ $id }}" @selected($campusId === (int) $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label class="form-label" for="sheet-class">{{ bi('Class') }}</label>
                    <select id="sheet-class" name="class_id" class="form-control w-44">
                        <option value="">{{ bi('All Classes') }}</option>
                        @foreach ($classes as $id => $name)
                            <option value="{{ $id }}" @selected($classId === (int) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">{{ bi('Show') }}</button>
                @if ($canSet && $rows->isNotEmpty())
                    <button type="button" class="btn btn-default ms-auto" x-data
                            @click="$dispatch('open-fee-modal', {{ \Illuminate\Support\Js::from(['ids' => $rows->pluck('id'), 'name' => bi('Same fee for everyone in this list') . ' (' . $rows->count() . ')']) }})">
                        <iconify-icon icon="lucide:users" width="16" aria-hidden="true"></iconify-icon>
                        {{ bi('Same fee for all') }}
                    </button>
                @endif
            </form>

            @if ($rows->isEmpty())
                <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ bi('No records found.') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-start">
                        <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                            <tr>
                                <th class="text-start px-3 py-2 w-10">#</th>
                                <th class="text-start px-3 py-2">{{ bi('Student') }}</th>
                                <th class="text-start px-3 py-2">{{ bi('Class') }}</th>
                                <th class="text-start px-3 py-2">{{ bi('Monthly Fee') }}</th>
                                @if ($hasFood)
                                    <th class="text-start px-3 py-2">{{ bi('Food Charges') }}</th>
                                    <th class="text-start px-3 py-2">{{ bi('Total') }}</th>
                                @endif
                                <th class="text-start px-3 py-2">{{ bi('Received for this month') }}</th>
                                <th class="text-start px-3 py-2">{{ bi('Still due') }}</th>
                                @if ($canSet)
                                    <th class="text-start px-3 py-2">{{ bi('Actions') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            <template x-for="(row, index) in rows" :key="row.id">
                                <tr class="border-b border-gray-100 dark:border-gray-700">
                                    <td class="px-3 py-1 text-gray-400 tabular-nums" x-text="index + 1"></td>
                                    <td class="px-3 py-1">
                                        <div class="font-medium text-gray-900 dark:text-white" x-text="row.name"></div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400"><span x-text="row.father"></span> · <span class="ltr" x-text="row.admission_no"></span></div>
                                    </td>
                                    <td class="px-3 py-1" x-text="row.class"></td>
                                    <td class="px-3 py-1 font-semibold tabular-nums" x-text="money(row.fee)"></td>
                                    @if ($hasFood)
                                        <td class="px-3 py-1 tabular-nums" x-text="row.pays_food ? money(row.food) : '—'"></td>
                                        <td class="px-3 py-1 font-semibold tabular-nums" x-text="money(row.fee + row.food)"></td>
                                    @endif
                                    <td class="px-3 py-1 tabular-nums" x-text="money(row.paid)"></td>
                                    <td class="px-3 py-1 tabular-nums" :class="row.remaining > 0 ? 'text-rose-700 dark:text-rose-400' : 'text-emerald-700 dark:text-emerald-400'" x-text="money(row.remaining)"></td>
                                    @if ($canSet)
                                        <td class="px-3 py-1">
                                            <button type="button" class="btn btn-default btn-xs" :aria-label="'{{ bi('Edit Fee') }}: ' + row.name" @click="edit(row)">
                                                <iconify-icon icon="lucide:pencil" width="14" aria-hidden="true"></iconify-icon>
                                                {{ bi('Edit Fee') }}
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>

    @if ($canSet)
        @include('schoolmanagement::pages.fees.partials.fee-modal')
    @endif
</x-layouts.backend-layout>
