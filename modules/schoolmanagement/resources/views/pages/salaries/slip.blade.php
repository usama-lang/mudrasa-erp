@extends('schoolmanagement::layouts.print')

@section('title', bi('Salary Slip'))
@section('campus', $payment->campus?->name ?? '')

@section('content')
    @php $money = fn ($v) => number_format((float) $v, 2); @endphp

    @foreach ([bi('Teacher Copy'), bi('Office Copy')] as $copy)
        <section style="{{ $loop->last ? '' : 'border-bottom: 1px dashed #9ca3af; padding-bottom: 14px; margin-bottom: 14px;' }}">
            <div class="doc-title">{{ bi('Salary Slip') }} <span style="font-weight:400;font-size:12px;">({{ $copy }})</span></div>
            <div class="meta">
                <div><b>{{ bi('Teacher') }}:</b> {{ $payment->teacher?->user?->full_name }}</div>
                <div><b>{{ bi('Employee ID') }}:</b> <span class="ltr">{{ $payment->teacher?->employee_id }}</span></div>
                <div><b>{{ bi('Designation') }}:</b> {{ $payment->teacher?->designation }}</div>
                <div><b>{{ bi('Month') }}:</b> <span class="ltr">{{ $payment->month }}</span></div>
                <div><b>{{ bi('Paid On') }}:</b> <span class="ltr">{{ $payment->paid_on->format('d-m-Y') }}</span></div>
                <div><b>{{ bi('Payment Method') }}:</b> {{ $methods[$payment->method] ?? $payment->method }}</div>
            </div>

            <table>
                <tbody>
                    <tr><td>{{ bi('Basic Salary') }}</td><td class="num">{{ $money($payment->basic) }}</td></tr>
                    <tr><td>{{ bi('Allowances') }}</td><td class="num">{{ $money($payment->allowances) }}</td></tr>
                    <tr><td>{{ bi('Deductions') }}</td><td class="num">− {{ $money($payment->deductions) }}</td></tr>
                    <tr class="totals"><td>{{ bi('Net Salary') }}</td><td class="num">{{ $money($payment->net) }}</td></tr>
                </tbody>
            </table>

            @if ($payment->remarks)
                <p><b>{{ bi('Remarks') }}:</b> {{ $payment->remarks }}</p>
            @endif

            <div class="sign">
                <span>{{ bi('Receiver Signature') }}</span>
                <span>{{ bi('Accountant Signature') }}</span>
            </div>
        </section>
    @endforeach
@endsection
