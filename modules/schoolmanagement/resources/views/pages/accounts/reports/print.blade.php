@extends('schoolmanagement::layouts.print')

@section('title', $title)

@section('content')
    <div class="doc-title">{{ $title }}</div>
    <div class="meta">
        @isset($from)
            <div><b>{{ bi('Period') }}:</b> <span class="ltr">{{ \Illuminate\Support\Carbon::parse($from)->format('d-m-Y') }} — {{ \Illuminate\Support\Carbon::parse($to)->format('d-m-Y') }}</span></div>
        @else
            <div><b>{{ bi('As of') }}:</b> <span class="ltr">{{ \Illuminate\Support\Carbon::parse($to)->format('d-m-Y') }}</span></div>
        @endisset
        <div><b>{{ bi('Fund') }}:</b> {{ $fundName ?? bi('All funds') }}</div>
        @if (($report_view === 'ledger') && $account)
            <div><b>{{ bi('Account') }}:</b> <span class="ltr">{{ $account->code }}</span> {{ $account->name }}</div>
        @endif
    </div>

    @include('schoolmanagement::pages.accounts.reports.partials.' . $report_view)

    <div class="sign">
        <span>{{ bi('Accountant Signature') }}</span>
        <span>{{ bi('Principal Signature') }}</span>
    </div>
@endsection
