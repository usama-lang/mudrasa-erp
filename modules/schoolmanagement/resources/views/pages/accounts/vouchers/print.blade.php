@extends('schoolmanagement::layouts.print')

@php
    $titles = ['receipt' => bi('Receipt Voucher'), 'payment' => bi('Payment Voucher'), 'journal' => bi('Journal Voucher')];
    $money = fn ($v) => (float) $v > 0 ? number_format((float) $v, 2) : '';
    $isJournal = $voucher->type === 'journal';
    // For receipts/payments the cash line is shown in the header, the rest as the body.
    $cashLine = $isJournal ? null : $voucher->lines->first(fn ($l) => $l->account?->isCashOrBank());
    $bodyLines = $isJournal ? $voucher->lines : $voucher->lines->reject(fn ($l) => $cashLine && $l->id === $cashLine->id);
@endphp

@section('title', $titles[$voucher->type] . ' ' . $voucher->voucher_no)
@section('campus', $voucher->campus?->name ?? '')

@section('toolbar_extra')
    @can('school_accounts.entry')
        <a href="{{ route('school.accounts.vouchers.create', ['type' => $voucher->type]) }}" class="toolbar-link">{{ bi('New Voucher') }}</a>
    @endcan
    <a href="{{ route('school.accounts.vouchers.index') }}" class="toolbar-link">{{ bi('Day Book') }}</a>
    @if (! $voucher->isCancelled())
        @can('school_accounts.cancel')
            <form method="POST" action="{{ route('school.accounts.vouchers.cancel', $voucher->id) }}" style="display:inline"
                  onsubmit="const r = prompt('{{ bi('Reason for cancelling') }}'); if (!r) return false; this.cancel_reason.value = r; return true;">
                @csrf
                <input type="hidden" name="cancel_reason">
                <button type="submit" style="background:#b91c1c">{{ bi('Cancel voucher') }}</button>
            </form>
        @endcan
    @endif
@endsection

@section('content')
    <style>
        .toolbar { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; }
        .toolbar-link { padding: 4px 14px; border-radius: 6px; background: #fff; color: #111827; text-decoration: none; border: 1px solid #d1d5db; }
        .cancelled-stamp { text-align: center; color: #b91c1c; font-weight: 700; border: 2px solid #b91c1c; border-radius: 8px; padding: 4px; margin-bottom: 10px; }
        .amount-box { display: inline-block; border: 2px solid var(--ink); border-radius: 6px; padding: 0 14px; font-size: 18px; font-weight: 700; }
        .sign { margin-top: 40px; }
        .sign span { min-width: 120px; }
    </style>

    @if (session('success'))
        <p role="status" style="text-align:center;color:#047857;font-weight:700;margin:0 0 8px;">{{ session('success') }}</p>
    @endif

    @if ($voucher->isCancelled())
        <div class="cancelled-stamp" role="status">
            {{ bi('Cancelled') }} — {{ $voucher->cancel_reason }}
            <span class="ltr">({{ $voucher->cancelled_at->format('d-m-Y') }})</span>
        </div>
    @endif

    <div class="doc-title">{{ $titles[$voucher->type] }}</div>

    <div class="meta">
        <div><b>{{ bi('Voucher No.') }}:</b> <span class="ltr">{{ $voucher->voucher_no }}</span></div>
        <div><b>{{ bi('Date') }}:</b> <span class="ltr">{{ $voucher->date->format('d-m-Y') }}</span></div>
        <div><b>{{ bi('Fund') }}:</b> {{ $voucher->fund?->name }}</div>
        @if ($voucher->reference)
            <div><b>{{ bi('Reference') }}:</b> <span class="ltr">{{ $voucher->reference }}</span></div>
        @endif
        @if ($voucher->party)
            <div><b>{{ $voucher->type === 'receipt' ? bi('Received from') : bi('Paid to') }}:</b> {{ $voucher->party }}</div>
        @endif
        @if ($cashLine)
            <div><b>{{ $voucher->type === 'receipt' ? bi('Received into') : bi('Paid from') }}:</b> {{ $cashLine->account?->name }}</div>
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ bi('Code') }}</th>
                <th>{{ bi('Account') }}</th>
                <th>{{ bi('Details') }}</th>
                @if ($isJournal)
                    <th class="num">{{ bi('Debit') }}</th>
                    <th class="num">{{ bi('Credit') }}</th>
                @else
                    <th class="num">{{ bi('Amount') }}</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($bodyLines as $line)
                <tr>
                    <td class="ltr">{{ $line->account?->code }}</td>
                    <td>{{ $line->account?->name }}</td>
                    <td>{{ $line->description }}</td>
                    @if ($isJournal)
                        <td class="num">{{ $money($line->debit) }}</td>
                        <td class="num">{{ $money($line->credit) }}</td>
                    @else
                        <td class="num">{{ number_format((float) $line->debit + (float) $line->credit, 2) }}</td>
                    @endif
                </tr>
            @endforeach
            <tr class="totals">
                <td colspan="3">{{ bi('Total') }}</td>
                @if ($isJournal)
                    <td class="num">{{ number_format((float) $voucher->lines->sum('debit'), 2) }}</td>
                    <td class="num">{{ number_format((float) $voucher->lines->sum('credit'), 2) }}</td>
                @else
                    <td class="num">{{ number_format((float) $voucher->amount, 2) }}</td>
                @endif
            </tr>
        </tbody>
    </table>

    @if ($voucher->description)
        <p style="margin-top:8px"><b>{{ bi('Description') }}:</b> {{ $voucher->description }}</p>
    @endif

    <p style="margin-top:8px">{{ bi('Amount') }}: <span class="amount-box ltr">{{ number_format((float) $voucher->amount, 2) }}</span></p>

    <div class="sign">
        <span>{{ bi('Prepared by') }}<br><small>{{ $voucher->creator?->full_name }}</small></span>
        <span>{{ bi('Checked by') }}</span>
        <span>{{ bi('Approved by') }}</span>
        @unless ($isJournal)
            <span>{{ $voucher->type === 'receipt' ? bi('Payer Signature') : bi('Receiver Signature') }}</span>
        @endunless
    </div>

    @if ($autoPrint)
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
@endsection
