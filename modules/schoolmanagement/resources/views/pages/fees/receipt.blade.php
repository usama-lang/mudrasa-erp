@extends('schoolmanagement::layouts.print')

@section('title', bi('Fee Receipt') . ' ' . $receipt->receipt_no)
@section('campus', $receipt->campus?->name ?? '')

@section('toolbar_extra')
    @can('school_fee.collect')
        <a href="{{ route('school.fees.create') }}" class="toolbar-link">{{ bi('Collect another fee') }}</a>
    @endcan
    <a href="{{ route('school.fees.index') }}" class="toolbar-link">{{ bi('All receipts') }}</a>
    @if (! $receipt->isCancelled())
        @can('school_fee.delete')
            <form method="POST" action="{{ route('school.fees.cancel', $receipt->id) }}" class="toolbar-cancel"
                  onsubmit="const r = prompt('{{ bi('Reason for cancelling') }}'); if (!r) return false; this.cancel_reason.value = r; return true;">
                @csrf
                <input type="hidden" name="cancel_reason">
                <button type="submit" class="danger">{{ bi('Cancel receipt') }}</button>
            </form>
        @endcan
    @endif
@endsection

@section('content')
    <style>
        .toolbar { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; }
        .toolbar-link { padding: 4px 14px; border-radius: 6px; background: #fff; color: #111827; text-decoration: none; border: 1px solid #d1d5db; }
        .toolbar-cancel { display: inline; }
        .toolbar button.danger { background: #b91c1c; }
        .receipt-copy { padding-bottom: 10px; }
        .receipt-copy + .receipt-copy { border-top: 1px dashed #9ca3af; margin-top: 12px; padding-top: 12px; }
        .receipt-title { display: flex; justify-content: space-between; align-items: center; font-size: 16px; font-weight: 700; margin-bottom: 6px; }
        .copy-label { font-size: 11px; font-weight: 400; color: #6b7280; border: 1px solid #d1d5db; border-radius: 999px; padding: 0 10px; }
        .cancelled-stamp { text-align: center; color: #b91c1c; font-weight: 700; border: 2px solid #b91c1c; border-radius: 8px; padding: 4px; margin-bottom: 10px; }
        .sign { margin-top: 24px; }
        @media print { .receipt-copy + .receipt-copy { break-inside: avoid; } }
    </style>

    @if (session('success'))
        <p class="toolbar-note" role="status" style="text-align:center;color:#047857;font-weight:700;margin:0 0 8px;">{{ session('success') }}</p>
    @endif

    @if ($receipt->isCancelled())
        <div class="cancelled-stamp" role="status">
            {{ bi('Cancelled') }} — {{ $receipt->cancel_reason }}
            <span class="ltr">({{ $receipt->cancelled_at->format('d-m-Y') }})</span>
        </div>
    @endif

    @include('schoolmanagement::pages.fees.partials.receipt-copy', ['copyLabel' => bi('Student Copy')])
    @include('schoolmanagement::pages.fees.partials.receipt-copy', ['copyLabel' => bi('Office Copy')])

    @if ($autoPrint)
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
@endsection
