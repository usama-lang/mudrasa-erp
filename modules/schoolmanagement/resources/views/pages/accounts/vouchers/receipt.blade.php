{{-- Money received (receipt voucher), printed on the shared madrasa slip. --}}
@php
    $heads = $voucher->lines->reject(fn ($line) => (float) $line->debit > 0);
    $purpose = $heads->count() > 1
        ? $heads->map(fn ($line) => $line->account?->name . ' ' . number_format((float) $line->credit))->implode('، ')
        : $heads->map(fn ($line) => $line->account?->name)->implode('');
    if ($voucher->description) {
        $purpose .= ' — ' . $voucher->description;
    }
@endphp
<x-receipt.page :title="bi('Receipt Voucher') . ' ' . $voucher->voucher_no" :auto-print="$autoPrint">
    <x-slot:toolbar>
        @can('school_accounts.entry')
            <a href="{{ route('school.accounts.vouchers.create', ['type' => $voucher->type]) }}">{{ bi('New Voucher') }}</a>
        @endcan
        <a href="{{ route('school.accounts.vouchers.index') }}">{{ bi('Day Book') }}</a>
        @if (! $voucher->isCancelled())
            @can('school_accounts.cancel')
                <form method="POST" action="{{ route('school.accounts.vouchers.cancel', $voucher->id) }}"
                      onsubmit="const r = prompt('{{ bi('Reason for cancelling') }}'); if (!r) return false; this.cancel_reason.value = r; return true;">
                    @csrf
                    <input type="hidden" name="cancel_reason">
                    <button type="submit" class="danger">{{ bi('Cancel voucher') }}</button>
                </form>
            @endcan
        @endif
    </x-slot:toolbar>

    @foreach (['ادا کنندہ کی کاپی', bi('Office Copy')] as $copyLabel)
        <x-receipt.slip
            :number="$voucher->voucher_no"
            :date="$voucher->date->format('d-m-Y')"
            :name="$voucher->party"
            :purpose="$purpose"
            :amount="$voucher->amount"
            last-label="فنڈ"
            :last="$voucher->fund?->name"
            :receiver="$voucher->creator?->full_name"
            :copy-label="$copyLabel"
            :cancelled="$voucher->isCancelled()"
            :cancel-reason="$voucher->cancel_reason"
        />
    @endforeach
</x-receipt.page>
