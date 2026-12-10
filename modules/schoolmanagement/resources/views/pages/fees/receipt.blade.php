<x-receipt.page :title="bi('Fee Receipt') . ' ' . $receipt->receipt_no" :auto-print="$autoPrint">
    <x-slot:toolbar>
        @can('school_fee.collect')
            <a href="{{ route('school.fees.create') }}">{{ bi('Collect another fee') }}</a>
        @endcan
        <a href="{{ route('school.fees.index') }}">{{ bi('All receipts') }}</a>
        @if (! $receipt->isCancelled())
            @can('school_fee.delete')
                <form method="POST" action="{{ route('school.fees.cancel', $receipt->id) }}"
                      onsubmit="const r = prompt('{{ bi('Reason for cancelling') }}'); if (!r) return false; this.cancel_reason.value = r; return true;">
                    @csrf
                    <input type="hidden" name="cancel_reason">
                    <button type="submit" class="danger">{{ bi('Cancel receipt') }}</button>
                </form>
            @endcan
        @endif
    </x-slot:toolbar>

    @include('schoolmanagement::pages.fees.partials.receipt-copy', ['copyLabel' => bi('Student Copy')])
    @include('schoolmanagement::pages.fees.partials.receipt-copy', ['copyLabel' => bi('Office Copy')])
</x-receipt.page>
