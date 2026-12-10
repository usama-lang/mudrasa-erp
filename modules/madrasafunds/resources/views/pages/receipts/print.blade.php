{{-- Fund / donation receipt, printed on the shared madrasa slip. --}}
@php
    $fundName = $receipt->fund?->name_urdu ?: $receipt->fund?->name;
    $purpose = collect([$receipt->mad, $receipt->department?->name, $receipt->description])->filter()->implode(' — ');
@endphp
<x-receipt.page :title="mf_bi('Print Receipt') . ' ' . $receipt->receipt_number" :auto-print="$autoPrint && ! $receipt->is_cancelled">
    <x-slot:toolbar>
        <a href="{{ route('admin.madrasafunds.receipts.index') }}">{{ mf_bi('Back to List') }}</a>
    </x-slot:toolbar>

    @foreach (['ادا کنندہ کی کاپی', 'دفتر کی کاپی'] as $copyLabel)
        <x-receipt.slip
            :number="$receipt->receipt_number"
            :date="$receipt->receipt_date?->format('d-m-Y')"
            :name="$receipt->student?->name ?? $receipt->donor_name"
            :purpose="$purpose"
            :amount="$receipt->amount"
            last-label="فنڈ"
            :last="$fundName"
            :receiver="$receipt->createdBy?->full_name"
            :copy-label="$copyLabel"
            :cancelled="(bool) $receipt->is_cancelled"
            :cancel-reason="$receipt->cancelled_reason"
        />
    @endforeach
</x-receipt.page>
