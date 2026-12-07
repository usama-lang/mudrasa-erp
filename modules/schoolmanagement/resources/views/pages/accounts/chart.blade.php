<x-layouts.backend-layout :breadcrumbs="$breadcrumbs">
    @php
        $typeLabels = ['asset' => bi('Assets'), 'liability' => bi('Liabilities'), 'equity' => bi('Capital & Funds'), 'income' => bi('Income'), 'expense' => bi('Expenses')];
    @endphp

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-3">
        {{-- Chart tree --}}
        <x-card class="xl:col-span-2">
            <h2 class="mb-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ bi('Chart of Accounts') }}</h2>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-start">
                    <thead class="bg-gray-50 dark:bg-gray-700 text-gray-600 dark:text-gray-300 text-xs">
                        <tr>
                            <th class="px-3 py-2">{{ bi('Code') }}</th>
                            <th class="px-3 py-2">{{ bi('Account Name') }}</th>
                            <th class="px-3 py-2">{{ bi('Account Type') }}</th>
                            <th class="px-3 py-2"><span class="sr-only">{{ bi('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groups as $group)
                            @include('schoolmanagement::pages.accounts.partials.chart-row', ['account' => $group, 'depth' => 0])
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-card>

        <div class="flex flex-col gap-4">
            {{-- Add account --}}
            <x-card>
                <h2 class="mb-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ bi('Add Account') }}</h2>
                <form method="POST" action="{{ route('school.accounts.chart.store') }}" class="flex flex-col gap-2" x-data="{ type: '{{ old('type', 'expense') }}' }">
                    @csrf
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="form-label" for="acc-code">{{ bi('Code') }}</label>
                            <input id="acc-code" name="code" class="form-control ltr" maxlength="20" required value="{{ old('code') }}">
                        </div>
                        <div class="col-span-2">
                            <label class="form-label" for="acc-name">{{ bi('Account Name') }}</label>
                            <input id="acc-name" name="name" class="form-control" maxlength="150" required value="{{ old('name') }}">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="form-label" for="acc-type">{{ bi('Account Type') }}</label>
                            <select id="acc-type" name="type" class="form-control" x-model="type">
                                @foreach ($typeLabels as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="form-label" for="acc-parent">{{ bi('Group') }}</label>
                            <select id="acc-parent" name="parent_id" class="form-control">
                                <option value="">—</option>
                                @foreach ($groupOptions as $g)
                                    <option value="{{ $g->id }}" x-show="type === '{{ $g->type }}'">{{ $g->code }} — {{ $g->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-3 text-sm">
                        <label class="flex items-center gap-1.5"><input type="checkbox" name="is_group" value="1" class="form-checkbox"> {{ bi('Group heading') }}</label>
                        <label class="flex items-center gap-1.5" x-show="type === 'asset'">
                            <select name="sub_type" class="form-control !h-8 w-32" aria-label="{{ bi('Cash / Bank') }}">
                                <option value="">{{ bi('Other') }}</option>
                                <option value="cash">{{ bi('Cash') }}</option>
                                <option value="bank">{{ bi('Bank') }}</option>
                            </select>
                        </label>
                        <label class="flex items-center gap-1.5" x-show="type === 'expense'"><input type="checkbox" name="zakat_eligible" value="1" class="form-checkbox"> {{ bi('Zakat can be spent here') }}</label>
                    </div>
                    <button type="submit" class="btn btn-primary self-start">{{ bi('Save') }}</button>
                </form>
            </x-card>

            {{-- Funds --}}
            <x-card>
                <h2 class="mb-2 text-sm font-semibold text-gray-700 dark:text-gray-200">{{ bi('Funds') }}</h2>
                <ul class="mb-3 flex flex-col divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach ($funds as $fund)
                        <li class="py-1.5" x-data="{ edit: false }">
                            <div class="flex items-center justify-between gap-2" x-show="!edit">
                                <span>
                                    <span class="font-medium">{{ $fund->name }}</span>
                                    <span class="ltr text-xs text-gray-400">{{ $fund->code }}</span>
                                    @if ($fund->is_restricted)<span class="badge badge-warning ms-1">{{ bi('Restricted') }}</span>@endif
                                    @unless ($fund->is_active)<span class="badge ms-1">{{ bi('Inactive') }}</span>@endunless
                                </span>
                                <button type="button" class="btn btn-default btn-xs" @click="edit = true" aria-label="{{ bi('Edit') }} {{ $fund->name }}">
                                    <iconify-icon icon="lucide:pencil" width="14" aria-hidden="true"></iconify-icon>
                                </button>
                            </div>
                            <form x-show="edit" x-cloak method="POST" action="{{ route('school.accounts.funds.update', $fund->id) }}" class="flex flex-wrap items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input name="code" value="{{ $fund->code }}" class="form-control !h-8 w-20 ltr" required aria-label="{{ bi('Code') }}">
                                <input name="name" value="{{ $fund->name }}" class="form-control !h-8 w-36" required aria-label="{{ bi('Fund Name') }}">
                                <label class="flex items-center gap-1 text-xs"><input type="hidden" name="is_restricted" value="0"><input type="checkbox" name="is_restricted" value="1" class="form-checkbox" @checked($fund->is_restricted)> {{ bi('Restricted') }}</label>
                                <label class="flex items-center gap-1 text-xs"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="form-checkbox" @checked($fund->is_active)> {{ bi('Active') }}</label>
                                <button type="submit" class="btn btn-primary btn-sm">{{ bi('Save') }}</button>
                                <button type="button" class="btn btn-default btn-sm" @click="edit = false">{{ bi('Cancel') }}</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <form method="POST" action="{{ route('school.accounts.funds.store') }}" class="flex flex-wrap items-end gap-2">
                    @csrf
                    <input name="code" class="form-control w-20 ltr" maxlength="20" placeholder="{{ bi('Code') }}" required aria-label="{{ bi('Code') }}">
                    <input name="name" class="form-control w-40" maxlength="150" placeholder="{{ bi('Fund Name') }}" required aria-label="{{ bi('Fund Name') }}">
                    <label class="flex items-center gap-1 text-xs"><input type="checkbox" name="is_restricted" value="1" class="form-checkbox"> {{ bi('Restricted') }}</label>
                    <button type="submit" class="btn btn-default">{{ bi('Add') }}</button>
                </form>
            </x-card>
        </div>
    </div>
</x-layouts.backend-layout>
