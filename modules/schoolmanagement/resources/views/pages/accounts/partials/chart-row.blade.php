{{-- One row of the chart of accounts, then its children. --}}
<tr class="border-b border-gray-100 dark:border-gray-700 {{ $account->is_group ? 'bg-gray-50/60 font-semibold dark:bg-white/5' : '' }}" x-data="{ edit: false }">
    <td class="px-3 py-1.5 ltr text-gray-500" style="padding-inline-start: {{ 0.75 + $depth * 1.25 }}rem">{{ $account->code }}</td>
    <td class="px-3 py-1.5">
        <span x-show="!edit">
            {{ $account->name }}
            @if ($account->sub_type === 'cash')<span class="badge badge-success ms-1">{{ bi('Cash') }}</span>@endif
            @if ($account->sub_type === 'bank')<span class="badge badge-info ms-1">{{ bi('Bank') }}</span>@endif
            @if ($account->zakat_eligible)<span class="badge badge-warning ms-1">{{ bi('Zakat eligible') }}</span>@endif
            @unless ($account->is_active)<span class="badge ms-1">{{ bi('Inactive') }}</span>@endunless
        </span>
        @can('school_accounts.manage')
            <form x-show="edit" x-cloak method="POST" action="{{ route('school.accounts.chart.update', $account->id) }}" class="flex flex-wrap items-center gap-2 font-normal">
                @csrf
                @method('PUT')
                <input type="hidden" name="type" value="{{ $account->type }}">
                <input type="hidden" name="parent_id" value="{{ $account->parent_id }}">
                <input type="hidden" name="is_group" value="{{ $account->is_group ? 1 : 0 }}">
                <input type="hidden" name="sub_type" value="{{ $account->sub_type }}">
                <input name="code" value="{{ $account->code }}" class="form-control !h-8 w-20 ltr" required aria-label="{{ bi('Code') }}">
                <input name="name" value="{{ $account->name }}" class="form-control !h-8 w-48" required aria-label="{{ bi('Account Name') }}">
                @if ($account->type === 'expense' && ! $account->is_group)
                    <label class="flex items-center gap-1 text-xs"><input type="hidden" name="zakat_eligible" value="0"><input type="checkbox" name="zakat_eligible" value="1" class="form-checkbox" @checked($account->zakat_eligible)> {{ bi('Zakat eligible') }}</label>
                @endif
                <label class="flex items-center gap-1 text-xs"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" class="form-checkbox" @checked($account->is_active)> {{ bi('Active') }}</label>
                <button type="submit" class="btn btn-primary btn-sm">{{ bi('Save') }}</button>
                <button type="button" class="btn btn-default btn-sm" @click="edit = false">{{ bi('Cancel') }}</button>
            </form>
        @endcan
    </td>
    <td class="px-3 py-1.5 text-xs text-gray-500">{{ bi(ucfirst($account->type)) }}</td>
    <td class="px-3 py-1.5">
        <div class="flex gap-1" x-show="!edit">
            @can('school_accounts.manage')
                <button type="button" class="btn btn-default btn-xs" @click="edit = true" aria-label="{{ bi('Edit') }} {{ $account->name }}">
                    <iconify-icon icon="lucide:pencil" width="14" aria-hidden="true"></iconify-icon>
                </button>
            @endcan
            @unless ($account->is_group)
                <a href="{{ route('school.accounts.reports.ledger', ['account' => $account->id]) }}" class="btn btn-default btn-xs" title="{{ bi('Ledger') }}" aria-label="{{ bi('Ledger') }} {{ $account->name }}">
                    <iconify-icon icon="lucide:book-text" width="14" aria-hidden="true"></iconify-icon>
                </a>
            @endunless
        </div>
    </td>
</tr>
@foreach ($account->children as $child)
    @include('schoolmanagement::pages.accounts.partials.chart-row', ['account' => $child, 'depth' => $depth + 1])
@endforeach
